<?php

namespace App\Console\Commands;

use App\Enums\BillingInterval;
use App\Enums\TenantStatus;
use App\Mail\Central\TenantReminderMail;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Services\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class TenantsSendReminders extends Command
{
    /**
     * So viele Tage vor der Verlängerung eines Jahrespakets wird erinnert.
     */
    private const RENEWAL_DAYS = 30;

    protected $signature = 'tenants:send-reminders';

    protected $description = 'Erinnert Vereine an das Ende der Testphase, den Ablauf der Lizenz und die Verlängerung von Jahrespaketen (TENANCY_MODE=multi)';

    public function handle(TenantManager $tenantManager): int
    {
        if (! $tenantManager->isMultiTenant()) {
            $this->error('Nur im Modus TENANCY_MODE=multi verfügbar.');

            return self::FAILURE;
        }

        $sent = 0;

        $tenants = Tenant::query()
            ->where('status', TenantStatus::Active)
            ->whereNotNull('provisioned_at')
            ->get();

        foreach ($tenants as $tenant) {
            foreach ([
                'trial_reminder' => $this->trialReminderFor($tenant),
                'license_reminder' => $this->licenseReminderFor($tenant),
            ] as $column => $reminder) {
                if ($reminder === null || ! $this->send($tenant, $reminder)) {
                    continue;
                }

                $tenant->forceFill([$column => $reminder])->save();
                $sent++;
            }

            $renewing = $this->renewingSubscriptionOf($tenant);

            if ($renewing !== null && $this->send($tenant, TenantReminderMail::RENEWAL)) {
                $renewing->update(['renewal_reminded_for' => $renewing->current_period_end]);
                $sent++;
            }
        }

        $this->info("{$sent} Erinnerung(en) verschickt.");

        return self::SUCCESS;
    }

    private function send(Tenant $tenant, string $reminder): bool
    {
        try {
            Mail::to($tenant->contact_email)->send(new TenantReminderMail($tenant, $reminder));
        } catch (Throwable $exception) {
            report($exception);
            $this->components->error("{$tenant->slug}: {$exception->getMessage()}");

            return false;
        }

        $this->line("{$tenant->slug}: {$reminder}");

        return true;
    }

    /**
     * Jahrespaket, das sich demnächst verlängert — je Laufzeit nur einmal.
     */
    private function renewingSubscriptionOf(Tenant $tenant): ?TenantSubscription
    {
        $subscription = $tenant->liveSubscription();

        // Bei "trialing" steht die erste Zahlung an, keine Verlängerung.
        if ($subscription?->stripe_status !== 'active'
            || $subscription->billing_interval !== BillingInterval::Yearly
            || $subscription->ends_at !== null
            || $subscription->current_period_end === null
            || ! $subscription->current_period_end->isBetween(now(), now()->addDays(self::RENEWAL_DAYS)->endOfDay())
            || $subscription->renewal_reminded_for?->equalTo($subscription->current_period_end)) {
            return null;
        }

        return $subscription;
    }

    /**
     * Fällige Erinnerung zur Testphase — jede nur einmal pro Frist.
     */
    private function trialReminderFor(Tenant $tenant): ?string
    {
        // Schon gebucht: Es geht ohne Zutun im bezahlten Paket weiter.
        if ($tenant->trial_ends_at === null || $tenant->liveSubscription() !== null) {
            return null;
        }

        $daysLeft = $tenant->trialDaysLeft();

        $due = match (true) {
            $daysLeft !== null && $daysLeft <= 1 => 'trial-1',
            $daysLeft !== null && $daysLeft <= 7 => 'trial-7',
            $daysLeft === null && $tenant->trial_ends_at->isAfter(now()->subDays(7)) => 'trial-ended',
            default => null,
        };

        return $this->unlessAlreadySent($due, $tenant->trial_reminder, ['trial-7', 'trial-1', 'trial-ended']);
    }

    /**
     * Fällige Erinnerung zum Lizenzablauf — jede nur einmal pro Frist.
     */
    private function licenseReminderFor(Tenant $tenant): ?string
    {
        if ($tenant->license_valid_until === null || $tenant->isOnTrial()) {
            return null;
        }

        $daysLeft = (int) now()->startOfDay()->diffInDays($tenant->license_valid_until->copy()->startOfDay(), false);

        $due = match (true) {
            $daysLeft < 0 => null,
            $daysLeft <= 7 => 'license-7',
            $daysLeft <= 30 => 'license-30',
            default => null,
        };

        return $this->unlessAlreadySent($due, $tenant->license_reminder, ['license-30', 'license-7']);
    }

    /**
     * Nicht erneut schicken, wenn diese oder eine spätere Stufe schon raus ist.
     *
     * @param  array<int, string>  $stages  in zeitlicher Reihenfolge
     */
    private function unlessAlreadySent(?string $due, ?string $lastSent, array $stages): ?string
    {
        if ($due === null) {
            return null;
        }

        $lastIndex = $lastSent === null ? -1 : (int) array_search($lastSent, $stages, true);

        return array_search($due, $stages, true) > $lastIndex ? $due : null;
    }
}
