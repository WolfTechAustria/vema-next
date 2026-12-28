<?php

namespace App\Console\Commands;

use App\Services\ClubTransfer\ClubImporter;
use App\Services\TenantManager;
use App\Services\TenantRegistration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Unique;
use Throwable;

class TenantsImport extends Command
{
    protected $signature = 'tenants:import
        {archive : Archiv von "club:export"}
        {slug : Adresse des Vereins}
        {--password= : Passwort des Archivs (sonst wird danach gefragt)}
        {--test-mail= : Nur Probekopie: alle E-Mails gehen an diese Adresse, geplante Aufgaben ruhen}
        {--replace : Vorhandene Probekopie ersetzen}';

    protected $description = 'Übernimmt einen Verein aus einer eigenen Installation auf die Plattform';

    public function handle(TenantManager $tenantManager, ClubImporter $importer): int
    {
        if (! $tenantManager->isMultiTenant()) {
            $this->error('Nur im Modus TENANCY_MODE=multi verfügbar.');

            return self::FAILURE;
        }

        $slug = (string) $this->argument('slug');
        $testMail = $this->option('test-mail');

        // Ob die Adresse schon belegt ist, prüft der Import selbst (Probekopie ersetzen).
        $slugRules = array_filter(TenantRegistration::slugRules(), fn (mixed $rule): bool => ! $rule instanceof Unique);

        $validator = Validator::make(
            ['slug' => $slug, 'test-mail' => $testMail],
            ['slug' => $slugRules, 'test-mail' => ['nullable', 'email']],
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $password = $this->option('password') ?? (string) $this->secret('Passwort des Archivs');

        try {
            $tenant = $importer->import(
                (string) $this->argument('archive'),
                $password,
                $slug,
                $testMail,
                (bool) $this->option('replace'),
                fn (string $step) => $this->line('▶ '.$step),
            );
        } catch (Throwable $exception) {
            report($exception);
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Fertig, alle Tabellen und Dateien stimmen mit dem Original überein: '.$tenant->url());

        $testMail === null
            ? $this->line('Der Verein ist jetzt aktiv, auch E-Mails und geplante Aufgaben.')
            : $this->line("Probekopie: Alle E-Mails gehen an {$testMail}, geplante Aufgaben ruhen.");

        return self::SUCCESS;
    }
}
