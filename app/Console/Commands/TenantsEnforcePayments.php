<?php

namespace App\Console\Commands;

use App\Models\BillingPayment;
use App\Models\Tenant;
use App\Services\Billing\PlanBilling;
use App\Services\TenantManager;
use Illuminate\Console\Command;
use Throwable;

class TenantsEnforcePayments extends Command
{
    protected $signature = 'tenants:enforce-payments';

    protected $description = 'Beendet Abos nach Ablauf der Nachfrist und holt nicht verschickte Zahlungsdaten nach (TENANCY_MODE=multi)';

    public function handle(TenantManager $tenantManager, PlanBilling $billing): int
    {
        if (! $tenantManager->isMultiTenant()) {
            $this->error('Nur im Modus TENANCY_MODE=multi verfügbar.');

            return self::FAILURE;
        }

        if (! $billing->isAvailable()) {
            return self::SUCCESS;
        }

        $ended = 0;

        $overdue = Tenant::query()
            ->whereNotNull('payment_failed_at')
            ->where('payment_failed_at', '<=', now()->subDays((int) config('billing.grace_days')))
            ->get();

        foreach ($overdue as $tenant) {
            try {
                if ($billing->enforcePayment($tenant)) {
                    $this->line("{$tenant->slug}: Abo beendet");
                    $ended++;
                }
            } catch (Throwable $exception) {
                report($exception);
                $this->components->error("{$tenant->slug}: {$exception->getMessage()}");
            }
        }

        BillingPayment::query()->whereNull('emailed_at')->get()->each(fn (BillingPayment $payment) => $billing->mailPayment($payment));

        $this->info("{$ended} Abo(s) wegen Zahlungsverzug beendet.");

        return self::SUCCESS;
    }
}
