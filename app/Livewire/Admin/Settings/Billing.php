<?php

namespace App\Livewire\Admin\Settings;

use App\Enums\BillingInterval;
use App\Enums\Limit;
use App\Enums\Plan;
use App\Http\Controllers\Auth\SupportLoginController;
use App\Models\Tenant;
use App\Services\Billing\PlanBilling;
use App\Services\DemoMode;
use App\Services\PlanEntitlements;
use App\Services\TenantManager;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use RuntimeException;
use Stripe\Exception\ApiErrorException;

/**
 * Paket buchen und bezahlen (nur Plattformbetrieb). Bezahlt wird auf den
 * Seiten von Stripe; freigeschaltet wird erst durch deren Meldung.
 */
class Billing extends Component
{
    public string $interval = BillingInterval::Yearly->value;

    public string $plan = '';

    public bool $isAustrianClub = false;

    #[Url(as: 'buchung')]
    public string $result = '';

    public function mount(PlanBilling $billing): void
    {
        $tenant = $this->tenant();
        $plans = $billing->plans();

        $preferred = $tenant->requested_plan;

        $this->plan = in_array($preferred, $plans, true) ? $preferred->value : Plan::Verein->value;
    }

    public function book(PlanBilling $billing): void
    {
        $this->authorizeBooking();

        $validated = $this->validate([
            'plan' => ['required', Rule::in(array_map(fn (Plan $plan) => $plan->value, $billing->plans()))],
            'interval' => ['required', Rule::enum(BillingInterval::class)],
            'isAustrianClub' => ['accepted'],
        ], [
            'isAustrianClub.accepted' => 'Online buchen können derzeit nur Vereine mit Sitz in Österreich. Schreibt uns für andere Länder bitte eine E-Mail.',
        ]);

        $this->redirectToStripe(fn () => $billing->checkoutUrl(
            $this->tenant(),
            Plan::from($validated['plan']),
            BillingInterval::from($validated['interval']),
            route('admin.settings.billing'),
        ), 'Ihr habt bereits ein laufendes Paket. Es wird jetzt angezeigt.');
    }

    public function manage(PlanBilling $billing): void
    {
        $this->authorizeBooking();

        abort_if($this->tenant()->stripe_id === null, 404);

        $this->redirectToStripe(fn () => $billing->portalUrl($this->tenant(), route('admin.settings.billing')));
    }

    /**
     * @param  callable(): ?string  $url
     */
    private function redirectToStripe(callable $url, string $messageWithoutUrl = ''): void
    {
        try {
            $target = $url();
        } catch (ApiErrorException|RuntimeException $exception) {
            report($exception);
            session()->flash('error', 'Die Verbindung zum Zahlungsanbieter hat nicht funktioniert. Bitte versucht es später noch einmal.');

            return;
        }

        if ($target === null) {
            session()->flash('success', $messageWithoutUrl);

            return;
        }

        $this->redirect($target);
    }

    /**
     * Grund, warum hier gerade nichts gebucht werden darf; sonst null.
     */
    private function lockedReason(): ?string
    {
        return match (true) {
            app(DemoMode::class)->isActive() => 'Im Testmodus kann kein Paket gebucht werden. Bitte zuerst den Testmodus beenden.',
            session()->has(SupportLoginController::SESSION_KEY) => 'Bei einer Support-Anmeldung kann kein Paket gebucht oder geändert werden.',
            default => null,
        };
    }

    private function authorizeBooking(): void
    {
        abort_unless((bool) auth()->guard('web')->user()?->hasRole('admin'), 403);
        abort_if($this->lockedReason() !== null, 403);
    }

    private function tenant(): Tenant
    {
        $tenant = app(TenantManager::class)->current();

        abort_if($tenant === null || ! app(PlanBilling::class)->isAvailable(), 404);

        return $tenant;
    }

    public function render(PlanBilling $billing, PlanEntitlements $entitlements): View
    {
        $tenant = $this->tenant()->refresh();
        $interval = BillingInterval::tryFrom($this->interval) ?? BillingInterval::Yearly;
        $members = $entitlements->activeMemberCount();
        $staff = $entitlements->activeStaffCount();

        return view('livewire.admin.settings.billing', [
            'tenant' => $tenant,
            'subscription' => $tenant->liveSubscription(),
            'lockedReason' => $this->lockedReason(),
            'firstPaymentAt' => $billing->firstPaymentAt($tenant),
            'taxPercent' => config('billing.tax_percent'),
            'members' => $members,
            'plans' => array_map(function (Plan $plan) use ($billing, $interval, $members, $staff): array {
                $memberLimit = $plan->limit(Limit::Members);
                $staffLimit = $plan->limit(Limit::Staff);

                return [
                    'plan' => $plan,
                    'net' => $billing->netCents($plan, $interval),
                    'memberLimit' => $memberLimit,
                    'staffLimit' => $staffLimit,
                    'tooSmall' => ($memberLimit !== null && $members > $memberLimit) || ($staffLimit !== null && $staff > $staffLimit),
                ];
            }, $billing->plans()),
        ])->layout('layouts.app', [
            'title' => 'Paket & Bezahlung | VEMA',
            'heading' => 'Einstellungen',
        ]);
    }
}
