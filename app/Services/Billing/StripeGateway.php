<?php

namespace App\Services\Billing;

use App\Enums\BillingInterval;
use App\Enums\Plan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use Carbon\CarbonInterface;
use Laravel\Cashier\Cashier;
use RuntimeException;
use Stripe\Price;
use Stripe\StripeClient;

/**
 * Alle Aufrufe an Stripe für die Bezahlung der Pakete.
 *
 * Produkte, Preise, Steuersatz und Portal werden an ihren Metadaten bzw. am
 * lookup_key erkannt, damit keine IDs in der Konfiguration stehen müssen.
 */
class StripeGateway
{
    public const PLAN_KEY = 'vema_plan';

    public const INTERVAL_KEY = 'vema_interval';

    private const SETUP_KEY = 'vema';

    private const TAX_MARKER = 'ust';

    private const PORTAL_MARKER = 'portal';

    /**
     * Link zur Bezahlseite von Stripe.
     */
    public function checkoutUrl(Tenant $tenant, Plan $plan, BillingInterval $interval, ?CarbonInterface $firstPaymentAt, string $successUrl, string $cancelUrl): string
    {
        $tenant->createOrGetStripeCustomer(['preferred_locales' => ['de']]);

        $this->expireOpenCheckouts($tenant);

        $subscription = $tenant->newSubscription('default', $this->priceId($plan, $interval));

        if ($firstPaymentAt !== null) {
            $subscription->trialUntil($firstPaymentAt);
        }

        return $subscription->checkout([
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'locale' => 'de',
            'payment_method_types' => config('billing.payment_methods'),
            'billing_address_collection' => 'required',
            'customer_update' => ['address' => 'auto', 'name' => 'auto'],
            'tax_id_collection' => ['enabled' => true],
            'subscription_data' => ['default_tax_rates' => [$this->taxRateId()]],
        ])->asStripeCheckoutSession()->url;
    }

    /**
     * Link zum Kundenportal (Zahlungsart, Paketwechsel, Kündigung).
     */
    public function portalUrl(Tenant $tenant, string $returnUrl): string
    {
        return $tenant->billingPortalUrl($returnUrl, [
            'configuration' => $this->portalConfigurationId()
                ?? throw new RuntimeException('Das Stripe-Kundenportal fehlt. Bitte "php artisan billing:setup" ausführen.'),
            'locale' => 'de',
        ]);
    }

    /**
     * Laufende Abos des Kunden bei Stripe — auch solche, deren Meldung noch
     * nicht angekommen ist.
     *
     * @return list<array<string, mixed>>
     */
    public function liveSubscriptions(string $customerId): array
    {
        $live = [];

        foreach ($this->client()->subscriptions->all(['customer' => $customerId, 'status' => 'all', 'limit' => 100])->autoPagingIterator() as $subscription) {
            if (in_array($subscription->status, TenantSubscription::LIVE_STATUSES, true)) {
                $live[] = $subscription->toArray();
            }
        }

        return $live;
    }

    /**
     * @return array<string, mixed>
     */
    public function subscription(string $subscriptionId): array
    {
        return $this->client()->subscriptions->retrieve($subscriptionId)->toArray();
    }

    /**
     * @return array<string, mixed>
     */
    public function cancelSubscription(string $subscriptionId): array
    {
        return $this->client()->subscriptions->cancel($subscriptionId, ['prorate' => false])->toArray();
    }

    /**
     * Zum Ende der bezahlten Laufzeit kündigen. Ein vorgemerkter Paketwechsel
     * entfällt, sonst lehnt Stripe die Kündigung ab.
     */
    public function cancelAtPeriodEnd(string $subscriptionId): void
    {
        $schedule = $this->client()->subscriptions->retrieve($subscriptionId)->schedule;

        if ($schedule !== null) {
            $this->client()->subscriptionSchedules->release(is_string($schedule) ? $schedule : $schedule->id);
        }

        $this->client()->subscriptions->update($subscriptionId, ['cancel_at_period_end' => true]);
    }

    /**
     * Kündigung zurücknehmen, sofern das Abo noch läuft.
     */
    public function resumeSubscription(string $subscriptionId): void
    {
        $subscription = $this->client()->subscriptions->retrieve($subscriptionId);

        if (in_array($subscription->status, TenantSubscription::LIVE_STATUSES, true)) {
            $this->client()->subscriptions->update($subscriptionId, ['cancel_at_period_end' => false]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function invoice(string $invoiceId): array
    {
        return $this->client()->invoices->retrieve($invoiceId)->toArray();
    }

    /**
     * Ist für das Abo noch eine Zahlung unterwegs? SEPA-Lastschriften brauchen
     * mehrere Werktage, die Rechnung bleibt so lange offen.
     */
    public function hasPendingPayment(string $subscriptionId): bool
    {
        $openInvoices = $this->client()->invoices->all(['subscription' => $subscriptionId, 'status' => 'open', 'limit' => 100]);

        foreach ($openInvoices->autoPagingIterator() as $invoice) {
            $payments = $this->client()->invoicePayments->all([
                'invoice' => $invoice->id,
                'limit' => 100,
                'expand' => ['data.payment.payment_intent'],
            ]);

            foreach ($payments->autoPagingIterator() as $payment) {
                if (($payment->payment->payment_intent->status ?? null) === 'processing') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Zahlungsart des Abos, z. B. "card" oder "sepa_debit".
     */
    public function paymentMethodType(string $subscriptionId): ?string
    {
        return $this->client()->subscriptions
            ->retrieve($subscriptionId, ['expand' => ['default_payment_method']])
            ->default_payment_method?->type;
    }

    public function customerIdOfCharge(string $chargeId): ?string
    {
        return $this->client()->charges->retrieve($chargeId)->customer;
    }

    /**
     * Legt Produkte, Preise, Steuersatz und Kundenportal an. Vorhandenes
     * bleibt; bei geänderten Preisen entsteht ein neuer Preis, laufende Abos
     * behalten den alten.
     *
     * @return list<string> was gemacht wurde
     */
    public function setup(): array
    {
        $log = [];
        $portalProducts = [];

        foreach (config('billing.prices') as $planValue => $amounts) {
            $plan = Plan::from($planValue);
            $productId = $this->ensureProduct($plan, $log);
            $priceIds = [];

            foreach (BillingInterval::cases() as $interval) {
                $priceIds[] = $this->ensurePrice($productId, $plan, $interval, $amounts[$interval->value], $log);
            }

            $portalProducts[] = ['product' => $productId, 'prices' => $priceIds];
        }

        if ($this->findTaxRateId() === null) {
            $this->client()->taxRates->create([
                'display_name' => 'USt.',
                'percentage' => config('billing.tax_percent'),
                'inclusive' => false,
                'country' => 'AT',
                'metadata' => [self::SETUP_KEY => self::TAX_MARKER],
            ]);
            $log[] = 'Steuersatz '.config('billing.tax_percent').' % USt. angelegt';
        }

        $log[] = $this->ensurePortal($portalProducts);

        return $log;
    }

    /**
     * @param  list<string>  $log
     */
    private function ensureProduct(Plan $plan, array &$log): string
    {
        foreach ($this->client()->products->all(['active' => true, 'limit' => 100])->autoPagingIterator() as $product) {
            if (($product->metadata[self::PLAN_KEY] ?? null) === $plan->value) {
                return $product->id;
            }
        }

        $log[] = "Produkt VEMA {$plan->label()} angelegt";

        return $this->client()->products->create([
            'name' => 'VEMA '.$plan->label(),
            'metadata' => [self::PLAN_KEY => $plan->value],
        ])->id;
    }

    /**
     * @param  list<string>  $log
     */
    private function ensurePrice(string $productId, Plan $plan, BillingInterval $interval, int $cents, array &$log): string
    {
        $existing = $this->findPrice($plan, $interval);

        if ($existing !== null && $existing->unit_amount === $cents && $existing->currency === config('billing.currency')) {
            return $existing->id;
        }

        $log[] = "Preis {$plan->label()} {$interval->label()} angelegt";

        return $this->client()->prices->create([
            'product' => $productId,
            'currency' => config('billing.currency'),
            'unit_amount' => $cents,
            'tax_behavior' => 'exclusive',
            'recurring' => ['interval' => $interval->stripeInterval()],
            'lookup_key' => $this->lookupKey($plan, $interval),
            'transfer_lookup_key' => true,
            'metadata' => [self::PLAN_KEY => $plan->value, self::INTERVAL_KEY => $interval->value],
        ])->id;
    }

    /**
     * @param  list<array{product: string, prices: list<string>}>  $products
     */
    private function ensurePortal(array $products): string
    {
        $settings = [
            'business_profile' => [
                'privacy_policy_url' => config('tenancy.website_url').'/datenschutz.html',
                'terms_of_service_url' => config('tenancy.website_url').'/agb.html',
            ],
            'features' => [
                'customer_update' => ['enabled' => true, 'allowed_updates' => ['name', 'email', 'address', 'tax_id']],
                // Rechnungen schreibt der Betreiber selbst.
                'invoice_history' => ['enabled' => false],
                'payment_method_update' => ['enabled' => true],
                'subscription_cancel' => ['enabled' => true, 'mode' => 'at_period_end'],
                'subscription_update' => [
                    'enabled' => true,
                    'default_allowed_updates' => ['price'],
                    'products' => $products,
                    'proration_behavior' => 'always_invoice',
                    'schedule_at_period_end' => ['conditions' => [
                        ['type' => 'decreasing_item_amount'],
                        ['type' => 'shortening_interval'],
                    ]],
                    'trial_update_behavior' => 'continue_trial',
                ],
            ],
            'metadata' => [self::SETUP_KEY => self::PORTAL_MARKER],
        ];

        $existingId = $this->portalConfigurationId();

        if ($existingId !== null) {
            $this->client()->billingPortal->configurations->update($existingId, $settings);

            return 'Kundenportal aktualisiert';
        }

        $this->client()->billingPortal->configurations->create($settings);

        return 'Kundenportal angelegt';
    }

    /**
     * Ältere, noch offene Bezahlseiten schließen, damit nicht zwei Abos entstehen.
     */
    public function expireOpenCheckouts(Tenant $tenant): void
    {
        $sessions = $this->client()->checkout->sessions->all([
            'customer' => $tenant->stripe_id,
            'status' => 'open',
            'limit' => 100,
        ]);

        foreach ($sessions->autoPagingIterator() as $session) {
            $this->client()->checkout->sessions->expire($session->id);
        }
    }

    private function priceId(Plan $plan, BillingInterval $interval): string
    {
        return $this->findPrice($plan, $interval)?->id
            ?? throw new RuntimeException('Der Preis fehlt in Stripe. Bitte "php artisan billing:setup" ausführen.');
    }

    private function findPrice(Plan $plan, BillingInterval $interval): ?Price
    {
        return $this->client()->prices->all([
            'lookup_keys' => [$this->lookupKey($plan, $interval)],
            'active' => true,
            'limit' => 1,
        ])->first();
    }

    private function lookupKey(Plan $plan, BillingInterval $interval): string
    {
        return "vema_{$plan->value}_{$interval->value}";
    }

    private function taxRateId(): string
    {
        return $this->findTaxRateId()
            ?? throw new RuntimeException('Der Steuersatz fehlt in Stripe. Bitte "php artisan billing:setup" ausführen.');
    }

    private function findTaxRateId(): ?string
    {
        foreach ($this->client()->taxRates->all(['active' => true, 'limit' => 100])->autoPagingIterator() as $taxRate) {
            if (($taxRate->metadata[self::SETUP_KEY] ?? null) === self::TAX_MARKER
                && (float) $taxRate->percentage === (float) config('billing.tax_percent')) {
                return $taxRate->id;
            }
        }

        return null;
    }

    private function portalConfigurationId(): ?string
    {
        foreach ($this->client()->billingPortal->configurations->all(['active' => true, 'limit' => 100])->autoPagingIterator() as $configuration) {
            if (($configuration->metadata[self::SETUP_KEY] ?? null) === self::PORTAL_MARKER) {
                return $configuration->id;
            }
        }

        return null;
    }

    private function client(): StripeClient
    {
        return Cashier::stripe();
    }
}
