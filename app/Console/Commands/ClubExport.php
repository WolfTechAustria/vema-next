<?php

namespace App\Console\Commands;

use App\Services\ClubTransfer\ClubExporter;
use App\Services\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

class ClubExport extends Command
{
    protected $signature = 'club:export';

    protected $description = 'Packt eine eigene Installation in ein verschlüsseltes Archiv für den Umzug auf die Plattform';

    public function handle(TenantManager $tenantManager, ClubExporter $exporter): int
    {
        if ($tenantManager->isMultiTenant()) {
            $this->error('Nur in einer eigenen Installation verfügbar (TENANCY_MODE=single).');

            return self::FAILURE;
        }

        $directory = storage_path('app/umzug');
        File::ensureDirectoryExists($directory, 0700);

        $path = $directory.DIRECTORY_SEPARATOR.'vema-umzug-'.now()->format('Y-m-d-His').'.zip';
        $password = Str::password(32, symbols: false);

        try {
            $result = $exporter->export($path, $password);
        } catch (Throwable $exception) {
            report($exception);
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Fertig: {$result['tables']} Tabellen mit {$result['rows']} Datensätzen, {$result['files']} Dateien.");
        $this->line('Archiv:   '.$path);
        $this->line('Passwort: '.$password);
        $this->warn('Das Archiv enthält alle Vereinsdaten. Passwort getrennt aufbewahren und das Archiv nach dem Umzug löschen.');

        return self::SUCCESS;
    }
}
