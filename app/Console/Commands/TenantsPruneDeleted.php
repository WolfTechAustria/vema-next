<?php

namespace App\Console\Commands;

use App\Enums\TenantStatus;
use App\Models\Tenant;
use App\Services\TenantDeletion;
use App\Services\TenantManager;
use Illuminate\Console\Command;

class TenantsPruneDeleted extends Command
{
    protected $signature = 'tenants:prune-deleted';

    protected $description = 'Löscht Vereine endgültig, deren Frist zur Wiederherstellung abgelaufen ist';

    public function handle(TenantManager $tenantManager, TenantDeletion $deletion): int
    {
        if (! $tenantManager->isMultiTenant()) {
            $this->error('Nur im Modus TENANCY_MODE=multi verfügbar.');

            return self::FAILURE;
        }

        $dueTenants = Tenant::query()
            ->where('status', TenantStatus::Deleting)
            ->where('deletion_due_at', '<=', now())
            ->get();

        $deleted = 0;

        foreach ($dueTenants as $tenant) {
            if ($deletion->purge($tenant)) {
                $this->line("{$tenant->slug}: gelöscht");
                $deleted++;
            } else {
                $this->components->error("{$tenant->slug}: Löschen fehlgeschlagen");
            }
        }

        $this->info("{$deleted} Verein(e) endgültig gelöscht.");

        return $deleted === $dueTenants->count() ? self::SUCCESS : self::FAILURE;
    }
}
