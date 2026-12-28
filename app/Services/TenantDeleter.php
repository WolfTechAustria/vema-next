<?php

namespace App\Services;

use App\Models\ClubStatistic;
use App\Models\ContractWithdrawal;
use App\Models\FederationEvent;
use App\Models\Tenant;
use App\Models\TenantActivity;
use App\Models\TenantSubscriptionItem;
use App\Services\Billing\PlanBilling;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Löscht einen Verein endgültig: Datenbank, Test-Datenbank, Dateien, eigene
 * Domains und den Eintrag in der zentralen Datenbank.
 */
class TenantDeleter
{
    public function __construct(
        private TenantManager $tenantManager,
        private PlanBilling $billing,
    ) {}

    public function delete(Tenant $tenant): void
    {
        if ($this->tenantManager->current()?->is($tenant)) {
            throw new RuntimeException('Der aktive Verein kann nicht gelöscht werden.');
        }

        // Zuerst, und bei einem Fehler Abbruch: sonst würde weiter abgebucht.
        $this->billing->cancelAll($tenant);

        // Nie bestätigte Registrierungen haben noch keine Datenbank.
        if ($tenant->provisioned_at !== null) {
            $this->dropDatabase($tenant->demoDatabase());
            $this->dropDatabase($tenant->database);
        }

        File::deleteDirectory($tenant->storagePath());

        foreach ($tenant->domains()->pluck('domain') as $domain) {
            Cache::forget('homepage.host.'.$domain);
        }

        // Nicht auf ON DELETE CASCADE verlassen (SQLite ohne Fremdschlüssel).
        $tenant->domains()->delete();
        TenantSubscriptionItem::query()->whereIn('subscription_id', $tenant->subscriptions()->select('id')->reorder())->delete();
        $tenant->subscriptions()->delete();
        // Zahlungen bleiben für die Buchhaltung des Betreibers.
        $tenant->payments()->update(['tenant_id' => null]);
        ContractWithdrawal::query()->where('tenant_id', $tenant->id)->update(['tenant_id' => null]);
        $tenant->events()->delete();
        $tenant->clubMemberships()->delete();
        $tenant->federationMemberships()->delete();
        TenantActivity::query()->where('tenant_id', $tenant->id)->delete();
        ClubStatistic::query()->where('tenant_id', $tenant->id)->delete();
        DB::connection('landlord')->table('tenant_mail_usage')->where('tenant_id', $tenant->id)->delete();
        DB::connection('landlord')->table('platform_news_seen')->where('tenant_id', $tenant->id)->delete();
        DB::connection('landlord')->table('federation_message_reads')
            ->where('club_id', $tenant->id)
            ->orWhereIn('federation_message_id', $tenant->federationMessages()->select('id'))
            ->delete();
        $tenant->federationFiles()->delete();
        $tenant->federationMessages()->delete();
        FederationEvent::query()->where('federation_id', $tenant->id)->delete();
        $this->forgetCache($tenant);
        $tenant->delete();
    }

    /**
     * Zwischengespeicherte Daten des Vereins (Präfix aus TenantManager::apply()).
     */
    private function forgetCache(Tenant $tenant): void
    {
        $prefix = config('cache.prefix').'tenant_'.$tenant->id.'_';
        $cache = DB::connection('landlord')->table('cache');

        // „_“ ist bei LIKE ein Platzhalter: Treffer anderer Vereine aussortieren.
        $keys = (clone $cache)->where('key', 'like', $prefix.'%')->pluck('key')
            ->filter(fn (string $key) => str_starts_with($key, $prefix));

        foreach ($keys->chunk(500) as $chunk) {
            (clone $cache)->whereIn('key', $chunk->all())->delete();
        }
    }

    private function dropDatabase(string $database): void
    {
        $connection = $this->tenantManager->tenantConnection();

        if (config("database.connections.{$connection}.driver") === 'sqlite') {
            File::delete($database);

            return;
        }

        // Nur Vereinsdatenbanken (Präfix) — niemals die zentrale oder fremde.
        if (! preg_match('/^[a-z0-9_]{1,64}$/', $database) || ! str_starts_with($database, config('tenancy.database_prefix'))) {
            throw new RuntimeException("Ungültiger Datenbankname: {$database}");
        }

        DB::connection($this->tenantManager->landlordConnection())->statement("DROP DATABASE IF EXISTS `{$database}`");
    }
}
