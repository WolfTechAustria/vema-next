<?php

namespace App\Services\Billing;

use App\Enums\BillingInterval;
use App\Enums\Plan;
use App\Enums\TenantStatus;
use App\Mail\Central\BillingPaymentMail;
use App\Mail\Central\PlatformNotificationMail;
use App\Mail\Central\TenantPaymentMail;
use App\Models\BillingPayment;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Services\TenantManager;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Throwable;

/**
 * Bezahlung der Pakete: Buchung, Abgleich des Stripe-Abos mit dem Paket des
 * Vereins, Nachfrist bei fehlgeschlagener Abbuchung.
 *
 * Maßgeblich ist immer der aktuelle Stand bei Stripe, nicht der Inhalt einer
 * Meldung: Meldungen können doppelt oder in falscher Reihenfolge kommen.
 */
class PlanBilling
{
    /**
     * Stripe verlangt für einen späteren Zahlungsbeginn mindestens 48 Stunden;
     * eine Stunde Reserve für die Zeit bis zum Aufruf.
     */
    private const MINIMUM_TRIAL_HOURS = 49;

    public function __construct(
        private StripeGateway $stripe,
        private TenantManager $tenantManager,
    ) {}

    /**
     * Online-Buchung möglich: Plattform-Betrieb mit hinterlegtem Stripe-Schlüssel.
     */
    public function isAvailable(): bool
    {
        return $this->tenantManager->isMultiTenant()
            && filled(config('cashier.secret'))
            && filled(config('cashier.webhook.secret'));
    }

    /**
     * Online buchbare Pakete.
     *
     * @return list<Plan>
     */
    public function plans(): array
    {
        return array_map(fn (string $plan) => Plan::from($plan), array_keys(config('billing.prices')));
    }

    /**
     * Nettopreis in Cent je Abrechnungszeitraum.
     */
    public function netCents(Plan $plan, BillingInterval $interval): int
    {
        return config("billing.prices.{$plan->value}.{$interval->value}")
            ?? throw new InvalidArgumentException("Das Paket {$plan->label()} ist nicht online buchbar.");
    }

    /**
     * Wann würde zum ersten Mal abgebucht? null = sofort bei der Buchung.
     */
    public function firstPaymentAt(Tenant $tenant): ?CarbonInterface
    {
        return $tenant->isOnTrial() && $tenant->trial_ends_at->gt(now()->addHours(self::MINIMUM_TRIAL_HOURS))
            ? $tenant->trial_ends_at
            : null;
    }

    /**
     * Link zur Bezahlseite; null, wenn der Verein schon ein laufendes Abo hat.
     */
    public function checkoutUrl(Tenant $tenant, Plan $plan, BillingInterval $interval, string $returnUrl): ?string
    {
        $this->netCents($plan, $interval);

        if ($tenant->liveSubscription() !== null) {
            return null;
        }

        // Bezahlt, aber die Meldung ist noch unterwegs: übernehmen statt doppelt buchen.
        if ($tenant->stripe_id !== null) {
            $existing = $this->stripe->liveSubscriptions($tenant->stripe_id);

            if ($existing !== []) {
                $this->sync($existing[0]);

                return null;
            }
        }

        return $this->stripe->checkoutUrl(
            $tenant,
            $plan,
            $interval,
            $this->firstPaymentAt($tenant),
            $returnUrl.'?buchung=ok',
            $returnUrl.'?buchung=abgebrochen',
        );
    }

    public function portalUrl(Tenant $tenant, string $returnUrl): string
    {
        return $this->stripe->portalUrl($tenant, $returnUrl);
    }

    /**
     * Aktuellen Stand eines Abos von Stripe übernehmen.
     */
    public function syncSubscription(string $subscriptionId): void
    {
        $this->sync($this->stripe->subscription($subscriptionId));
    }

    /**
     * @param  array<string, mixed>  $stripeSubscription
     */
    private function sync(array $stripeSubscription): void
    {
        DB::connection('landlord')->transaction(function () use ($stripeSubscription): void {
            $tenant = $this->lockedTenant($stripeSubscription['customer']);

            if ($tenant === null) {
                return;
            }

            $previous = TenantSubscription::query()->where('tenant_id', $tenant->id)->firstWhere('stripe_id', $stripeSubscription['id']);
            $wasLive = $previous?->isLive() ?? false;
            $subscription = $this->store($tenant, $stripeSubscription);

            if ($subscription->isLive()) {
                $this->grant($tenant, $subscription);
                $this->notifyAboutChanges($tenant, $wasLive ? $previous : null, $subscription);
            } elseif ($wasLive && $tenant->fresh()->liveSubscription() === null) {
                $this->revoke($tenant, $previous, $subscription, ($stripeSubscription['cancellation_details']['reason'] ?? null) === 'payment_failed');
            }
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function store(Tenant $tenant, array $data): TenantSubscription
    {
        $item = $data['items']['data'][0];
        $price = $item['price'];
        $endsAt = $data['ended_at'] ?? $data['cancel_at'] ?? (($data['cancel_at_period_end'] ?? false) ? $item['current_period_end'] : null);

        /** @var TenantSubscription $subscription */
        $subscription = $tenant->subscriptions()->updateOrCreate(['stripe_id' => $data['id']], [
            'type' => 'default',
            'stripe_status' => $data['status'],
            'stripe_price' => $price['id'],
            'quantity' => $item['quantity'] ?? 1,
            'plan' => Plan::tryFrom($price['metadata'][StripeGateway::PLAN_KEY] ?? ''),
            'billing_interval' => BillingInterval::tryFrom($price['metadata'][StripeGateway::INTERVAL_KEY] ?? ''),
            'current_period_end' => $this->date($item['current_period_end'] ?? null),
            'trial_ends_at' => $this->date($data['trial_end'] ?? null),
            'ends_at' => $this->date($endsAt),
        ]);

        $subscription->items()->where('stripe_id', '!=', $item['id'])->delete();
        $subscription->items()->updateOrCreate(['stripe_id' => $item['id']], [
            'stripe_product' => $price['product'],
            'stripe_price' => $price['id'],
            'quantity' => $item['quantity'] ?? 1,
        ]);

        return $subscription;
    }

    /**
     * Paket des laufenden Abos freischalten.
     */
    private function grant(Tenant $tenant, TenantSubscription $subscription): void
    {
        if ($subscription->plan === null) {
            $this->notifyPlatform($tenant, 'Unbekannter Preis im Abo', "Das Abo {$subscription->stripe_id} hat keinen VEMA-Preis. Das Paket wurde nicht geändert.");

            return;
        }

        // Nur wieder in Ordnung, wenn Stripe das Abo selbst so führt.
        if (in_array($subscription->stripe_status, ['active', 'trialing'], true)) {
            $tenant->payment_failed_at = null;
        }

        $changed = $tenant->plan !== $subscription->plan;

        // Ein altes Lizenzdatum würde den bezahlten Verein sonst aussperren.
        $tenant->fill(['plan' => $subscription->plan, 'license_valid_until' => null])->save();

        if ($changed) {
            $tenant->recordEvent('Paket über Stripe gebucht', [
                'Paket' => $subscription->plan->label(),
                'Abrechnung' => $subscription->billing_interval?->label(),
            ]);
        }
    }

    /**
     * Buchung, Paketwechsel und Kündigung an den Betreiber melden. Verglichen
     * wird mit dem zuletzt gespeicherten Stand, damit jede Änderung nur einmal
     * gemeldet wird.
     */
    private function notifyAboutChanges(Tenant $tenant, ?TenantSubscription $previous, TenantSubscription $current): void
    {
        if ($current->plan === null) {
            return;
        }

        $booked = $this->describe($current);

        if ($previous === null) {
            $this->notifyPlatform($tenant, 'Paket gebucht', $current->stripe_status === 'trialing' && $current->trial_ends_at !== null
                ? "{$booked}. Die Testphase läuft noch, die erste Abbuchung erfolgt am {$current->trial_ends_at->format('d.m.Y')}."
                : "{$booked}. Die Abbuchung beginnt sofort, die Daten für die Rechnung folgen in einer eigenen E-Mail.", isWarning: false);
        } elseif ($previous->plan !== $current->plan || $previous->billing_interval !== $current->billing_interval) {
            $this->notifyPlatform($tenant, 'Paket gewechselt', "Bisher {$this->describe($previous)}, jetzt {$booked}.", isWarning: false);
        }

        if ($previous?->ends_at === null && $current->ends_at !== null) {
            $this->notifyPlatform($tenant, 'Paket gekündigt', "{$booked}. Das Paket läuft noch bis {$current->ends_at->format('d.m.Y')}, danach gilt Starter.");
        } elseif ($previous?->ends_at !== null && $current->ends_at === null) {
            $this->notifyPlatform($tenant, 'Kündigung zurückgenommen', "{$booked}. Das Paket verlängert sich wieder.", isWarning: false);
        }
    }

    private function describe(TenantSubscription $subscription): string
    {
        return implode(', ', array_filter([$subscription->plan?->label(), $subscription->billing_interval?->label()]));
    }

    /**
     * Abo beendet: weiter mit dem kostenlosen Paket, Daten bleiben erhalten.
     * Liegt es an der Zahlung, erfährt es der Verein, egal ob VEMA oder Stripe
     * das Abo beendet hat; ebenso, wenn es vor dem Ende der Laufzeit endet.
     */
    private function revoke(Tenant $tenant, TenantSubscription $previous, TenantSubscription $ended, bool $endedByStripeForPayment): void
    {
        $isPaymentIssue = $endedByStripeForPayment || $tenant->payment_failed_at !== null;

        $tenant->fill(['plan' => Plan::Starter, 'payment_failed_at' => null])->save();
        $tenant->recordEvent('Abo beendet, weiter mit Paket Starter');

        if ($isPaymentIssue) {
            $this->mailAfterCommit($tenant->contact_email, new TenantPaymentMail($tenant, TenantPaymentMail::ENDED));
            $this->notifyPlatform($tenant, 'Abo wegen Zahlungsverzug beendet', 'Die offene Rechnung bitte in Stripe prüfen und bei Bedarf stornieren.');
        } elseif ($this->endedEarly($previous, $ended)) {
            // Bei einer Löschung ist der Verein schon informiert.
            if ($tenant->status !== TenantStatus::Deleting) {
                $this->mailAfterCommit($tenant->contact_email, new TenantPaymentMail($tenant, TenantPaymentMail::ENDED_EARLY, $ended->plan));
            }

            $this->notifyPlatform($tenant, 'Paket sofort beendet', "{$this->describe($ended)}. Es gilt ab sofort Starter. Ob etwas zu erstatten oder eine Rechnung zu stornieren ist, bitte in Stripe prüfen.");
        }
    }

    /**
     * Vor dem angekündigten bzw. bezahlten Ende beendet? Stripe beendet ein
     * gekündigtes Abo nicht auf die Sekunde genau, daher eine Stunde Spielraum.
     */
    private function endedEarly(TenantSubscription $previous, TenantSubscription $ended): bool
    {
        $plannedEnd = $previous->ends_at ?? $ended->current_period_end;

        return $plannedEnd === null || ($ended->ends_at ?? now())->lt($plannedEnd->copy()->subHour());
    }

    /**
     * Rechnung bezahlt: Nachfrist aufheben und Daten für die Rechnung schicken.
     */
    public function handlePaidInvoice(string $invoiceId): void
    {
        $invoice = $this->stripe->invoice($invoiceId);
        $subscriptionId = $this->subscriptionIdOf($invoice);

        if ($subscriptionId !== null) {
            $this->syncSubscription($subscriptionId);
        }

        // Testphase und Guthaben erzeugen Rechnungen über 0 €.
        if ($invoice['status'] !== 'paid' || $invoice['total'] <= 0) {
            return;
        }

        $tenant = Tenant::query()->where('stripe_id', $invoice['customer'])->first();

        if ($tenant === null) {
            return;
        }

        $payment = BillingPayment::query()->firstOrCreate(
            ['stripe_invoice_id' => $invoice['id']],
            $this->paymentAttributes($tenant, $invoice, $subscriptionId),
        );

        if ($payment->wasRecentlyCreated) {
            DB::connection('landlord')->afterCommit(fn () => $this->mailPayment($payment));
        }
    }

    /**
     * @param  array<string, mixed>  $invoice
     * @return array<string, mixed>
     */
    private function paymentAttributes(Tenant $tenant, array $invoice, ?string $subscriptionId): array
    {
        $net = $invoice['total_excluding_tax'] ?? $invoice['total'];
        $address = $invoice['customer_address'] ?? [];

        return [
            'tenant_id' => $tenant->id,
            'club_name' => $tenant->name,
            'net_cents' => $net,
            'tax_cents' => $invoice['total'] - $net,
            'gross_cents' => $invoice['total'],
            'paid_at' => $this->date($invoice['status_transitions']['paid_at'] ?? null) ?? now(),
            'details' => [
                'name' => $invoice['customer_name'] ?? $tenant->name,
                'email' => $invoice['customer_email'] ?? $tenant->contact_email,
                'address' => array_values(array_filter([
                    $address['line1'] ?? null,
                    $address['line2'] ?? null,
                    trim(($address['postal_code'] ?? '').' '.($address['city'] ?? '')),
                    $address['country'] ?? null,
                ])),
                'country' => $address['country'] ?? null,
                'tax_ids' => array_values(array_filter(Arr::pluck($invoice['customer_tax_ids'] ?? [], 'value'))),
                'amount_paid' => $invoice['amount_paid'],
                'payment_method' => $subscriptionId !== null ? $this->stripe->paymentMethodType($subscriptionId) : null,
                'stripe_number' => $invoice['number'] ?? null,
                'lines' => array_map(fn (array $line) => [
                    'description' => $line['description'] ?? '',
                    'cents' => $line['amount'],
                    'from' => $this->date($line['period']['start'] ?? null)?->format('d.m.Y'),
                    'to' => $this->date($line['period']['end'] ?? null)?->format('d.m.Y'),
                ], $invoice['lines']['data'] ?? []),
            ],
        ];
    }

    /**
     * Zahlungsdaten an den Betreiber; ein Fehlschlag wird täglich nachgeholt.
     */
    public function mailPayment(BillingPayment $payment): void
    {
        $recipient = config('billing.notification_email');

        if (blank($recipient)) {
            return;
        }

        try {
            Mail::to($recipient)->send(new BillingPaymentMail($payment));
            $payment->update(['emailed_at' => now()]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Abbuchung fehlgeschlagen: Nachfrist beginnt (nur beim ersten Mal).
     */
    public function handleFailedInvoice(string $invoiceId): void
    {
        $invoice = $this->stripe->invoice($invoiceId);
        $subscriptionId = $this->subscriptionIdOf($invoice);

        // Inzwischen bezahlt oder storniert: veraltete Meldung.
        if ($subscriptionId === null || $invoice['status'] !== 'open') {
            return;
        }

        $this->syncSubscription($subscriptionId);

        DB::connection('landlord')->transaction(function () use ($invoice, $subscriptionId): void {
            $tenant = $this->lockedTenant($invoice['customer']);

            if ($tenant === null
                || $tenant->payment_failed_at !== null
                || $tenant->liveSubscription()?->stripe_id !== $subscriptionId) {
                return;
            }

            $tenant->update(['payment_failed_at' => now()]);
            $tenant->recordEvent('Abbuchung fehlgeschlagen', ['Frist' => $tenant->paymentGraceEndsAt()->format('d.m.Y')]);

            $this->mailAfterCommit($tenant->contact_email, new TenantPaymentMail($tenant, TenantPaymentMail::FAILED));
            $this->notifyPlatform($tenant, 'Abbuchung fehlgeschlagen', 'Rückfall auf Starter am '.$tenant->paymentGraceEndsAt()->format('d.m.Y').', falls bis dahin nicht bezahlt wird.');
        });
    }

    /**
     * Rückbuchung: nur Hinweis an den Betreiber, keine automatische Sperre.
     *
     * @param  array<string, mixed>  $dispute
     */
    public function handleDispute(array $dispute): void
    {
        $customerId = $this->stripe->customerIdOfCharge($dispute['charge']);
        $tenant = $customerId === null ? null : Tenant::query()->where('stripe_id', $customerId)->first();

        if ($tenant === null) {
            return;
        }

        $tenant->recordEvent('Zahlung zurückgebucht', ['Betrag' => BillingPayment::euro($dispute['amount'])]);
        $this->notifyPlatform($tenant, 'Zahlung zurückgebucht', BillingPayment::euro($dispute['amount']).' wurden zurückgebucht. Das Paket bleibt vorerst freigeschaltet.');
    }

    /**
     * Nachfrist abgelaufen: Abo beenden, weiter mit Starter. Hat der Verein
     * inzwischen bezahlt, wird nur der Stand übernommen; ist eine Zahlung noch
     * unterwegs, wird ihr Ergebnis abgewartet.
     *
     * @return bool ob das Abo beendet wurde
     */
    public function enforcePayment(Tenant $tenant): bool
    {
        $subscription = $tenant->liveSubscription();

        if ($subscription === null) {
            $tenant->update(['payment_failed_at' => null]);

            return false;
        }

        $this->syncSubscription($subscription->stripe_id);

        if ($tenant->refresh()->payment_failed_at === null || $tenant->liveSubscription() === null) {
            return false;
        }

        if ($this->stripe->hasPendingPayment($subscription->stripe_id)) {
            return false;
        }

        $this->sync($this->stripe->cancelSubscription($subscription->stripe_id));

        return true;
    }

    /**
     * Vor dem Löschen eines Vereins: alle Abos sofort beenden. Der Stand wird
     * gleich gespeichert, damit die Meldung von Stripe während der Löschung
     * keine E-Mail über ein beendetes Paket auslöst.
     */
    public function cancelAll(Tenant $tenant): void
    {
        if ($tenant->stripe_id === null) {
            return;
        }

        foreach ($this->stripe->liveSubscriptions($tenant->stripe_id) as $subscription) {
            $this->stripe->cancelSubscription($subscription['id']);
            $tenant->subscriptions()->where('stripe_id', $subscription['id'])->update(['stripe_status' => 'canceled']);
        }
    }

    /**
     * Vor der Löschung durch den Verein: laufende Abos nicht mehr verlängern.
     *
     * @return list<string> Abos, die nicht schon vorher gekündigt waren
     */
    public function cancelAtPeriodEnd(Tenant $tenant): array
    {
        if ($tenant->stripe_id === null) {
            return [];
        }

        $this->stripe->expireOpenCheckouts($tenant);

        $canceled = [];

        foreach ($this->stripe->liveSubscriptions($tenant->stripe_id) as $subscription) {
            if (($subscription['cancel_at_period_end'] ?? false) || ($subscription['cancel_at'] ?? null) !== null) {
                continue;
            }

            $this->stripe->cancelAtPeriodEnd($subscription['id']);
            $canceled[] = $subscription['id'];
        }

        return $canceled;
    }

    /**
     * Kündigungen durch cancelAtPeriodEnd() zurücknehmen.
     *
     * @param  list<string>  $subscriptionIds
     */
    public function resume(array $subscriptionIds): void
    {
        foreach ($subscriptionIds as $subscriptionId) {
            $this->stripe->resumeSubscription($subscriptionId);
        }
    }

    /**
     * Verein zum Stripe-Kunden, gesperrt gegen gleichzeitige Meldungen.
     */
    private function lockedTenant(string $customerId): ?Tenant
    {
        return Tenant::query()->where('stripe_id', $customerId)->lockForUpdate()->first();
    }

    /**
     * @param  array<string, mixed>  $invoice
     */
    private function subscriptionIdOf(array $invoice): ?string
    {
        return $invoice['parent']['subscription_details']['subscription'] ?? null;
    }

    private function date(?int $timestamp): ?CarbonImmutable
    {
        return $timestamp === null
            ? null
            : CarbonImmutable::createFromTimestamp($timestamp, config('app.timezone'));
    }

    private function notifyPlatform(Tenant $tenant, string $event, string $details, bool $isWarning = true): void
    {
        $this->mailAfterCommit(config('billing.notification_email'), new PlatformNotificationMail($tenant, $event, $details, $isWarning));
    }

    /**
     * Ein Fehler beim Versand darf die Verarbeitung nicht rückgängig machen.
     */
    private function mailAfterCommit(?string $recipient, Mailable $mail): void
    {
        if (blank($recipient)) {
            return;
        }

        DB::connection('landlord')->afterCommit(function () use ($recipient, $mail): void {
            try {
                Mail::to($recipient)->send($mail);
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }
}
