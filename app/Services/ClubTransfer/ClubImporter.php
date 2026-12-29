<?php

namespace App\Services\ClubTransfer;

use App\Enums\Plan;
use App\Enums\TenantStatus;
use App\Models\HomepageSetting;
use App\Models\Setting;
use App\Models\Tenant;
use App\Services\TenantDeleter;
use App\Services\TenantManager;
use App\Services\TenantProvisioner;
use Closure;
use Generator;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Übernimmt einen Verein aus einer eigenen Installation (Archiv von
 * "club:export") auf die Plattform und vergleicht danach jede Tabelle und jede
 * Datei mit dem Original.
 *
 * Bis zum erfolgreichen Abschluss ist der Verein gesperrt und als Probekopie
 * markiert — nur eine solche darf ein weiterer Import ersetzen.
 */
class ClubImporter
{
    private const BATCH_ROWS = 200;

    private const BATCH_BYTES = 1_000_000;

    public function __construct(
        private ClubTables $tables,
        private TenantManager $tenantManager,
        private TenantProvisioner $provisioner,
        private TenantDeleter $deleter,
    ) {}

    /**
     * @param  string|null  $rehearsalEmail  Probekopie: alle E-Mails gehen an diese Adresse, geplante Aufgaben ruhen
     * @param  Closure(string): void  $report
     */
    public function import(string $archivePath, string $password, string $slug, ?string $rehearsalEmail, bool $replace, Closure $report): Tenant
    {
        $zip = new ZipArchive;

        if (! File::isFile($archivePath) || $zip->open($archivePath, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException("Das Archiv {$archivePath} kann nicht geöffnet werden.");
        }

        try {
            $zip->setPassword($password);
            $manifest = $this->manifest($zip);
            $tenant = $this->tenant($slug, $manifest['club'], $rehearsalEmail, $replace);

            $this->tenantManager->runFor($tenant, function (Tenant $tenant) use ($zip, $manifest, $rehearsalEmail, $report): void {
                $report('Datenbank übernehmen ('.count($manifest['tables']).' Tabellen)');
                $this->importTables($zip, $manifest['tables']);

                $report('Dateien übernehmen ('.count($manifest['files']).')');
                $this->importFiles($zip, $manifest['files'], $tenant);

                $report('Datenbank auf den Stand der Plattform bringen');
                $this->migrate();
                $this->adjustSettings($manifest['club'], $rehearsalEmail !== null);
            });
        } finally {
            $zip->close();
        }

        $this->deleter->forgetCache($tenant);

        $tenant->forceFill([
            'status' => TenantStatus::Active,
            'rehearsal_email' => $rehearsalEmail,
        ])->save();

        $tenant->recordEvent($rehearsalEmail === null ? 'Verein übernommen' : 'Probekopie eingespielt', ['Stand' => $manifest['created_at']]);

        return $tenant;
    }

    /**
     * @return array{created_at: string, club: array{name: string, email: ?string, mail_from: array{address: ?string, name: ?string}}, tables: array<string, array{definition: list<string>, rows: int, checksum: string}>, files: array<string, string>}
     */
    private function manifest(ZipArchive $zip): array
    {
        $content = $zip->getFromName('manifest.json');

        if ($content === false) {
            throw new RuntimeException('Das Passwort ist falsch, oder die Datei ist kein Umzugsarchiv.');
        }

        $manifest = json_decode($content, true, flags: JSON_THROW_ON_ERROR);

        if (($manifest['format'] ?? null) !== ClubExporter::FORMAT) {
            throw new RuntimeException('Das Archiv stammt aus einer anderen Version von VEMA. Bitte beide Installationen aktualisieren und neu exportieren.');
        }

        $isSqlite = config('database.connections.'.$this->tenantManager->tenantConnection().'.driver') === 'sqlite';

        if (($manifest['driver'] === 'sqlite') !== $isSqlite) {
            throw new RuntimeException('Die Datenbanken der beiden Installationen passen nicht zusammen.');
        }

        // Dateien *.php.php heißen im Migrator ohne beide Endungen gleich wie in der Datenbank.
        $known = array_keys(app('migrator')->getMigrationFiles([database_path('migrations')]));
        $unknown = array_diff($manifest['migrations'], $known);

        if ($unknown !== []) {
            throw new RuntimeException('Die andere Installation ist neuer als die Plattform oder enthält unbekannte Migrationen: '.implode(', ', $unknown));
        }

        foreach (array_map(strval(...), array_keys($manifest['files'])) as $name) {
            if (! preg_match('#^files/(private|branding)/.#', $name) || in_array('..', explode('/', str_replace('\\', '/', $name)), true)) {
                throw new RuntimeException("Unzulässiger Dateiname im Archiv: {$name}");
            }
        }

        return $manifest;
    }

    /**
     * @param  array{name: string, email: ?string, mail_from: array{address: ?string, name: ?string}}  $club
     */
    private function tenant(string $slug, array $club, ?string $rehearsalEmail, bool $replace): Tenant
    {
        $tenant = Tenant::query()->where('slug', $slug)->first();

        if ($tenant !== null) {
            if (! $replace || $tenant->rehearsal_email === null) {
                throw new RuntimeException($tenant->rehearsal_email === null
                    ? "Die Adresse {$slug} gehört zu einem echten Verein und wird nicht überschrieben."
                    : "Unter {$slug} gibt es schon eine Probekopie. Zum Ersetzen --replace angeben.");
            }

            $tenant->update(['status' => TenantStatus::Suspended]);
        } else {
            $email = $club['email'] ?: $club['mail_from']['address'];

            $tenant = Tenant::create([
                'slug' => $slug,
                'name' => $club['name'],
                'database' => $this->provisioner->databaseNameFor($slug),
                'status' => TenantStatus::Suspended,
                'plan' => Plan::VereinPlus,
                'contact_name' => $club['name'],
                'contact_email' => Str::lower((string) $email),
                'email_verified_at' => now(),
                'provisioned_at' => now(),
                'rehearsal_email' => $rehearsalEmail ?? $email,
            ]);
        }

        $this->provisioner->createDatabases($tenant);

        return $tenant;
    }

    /**
     * @param  array<string, array{definition: list<string>, rows: int, checksum: string}>  $tables
     */
    private function importTables(ZipArchive $zip, array $tables): void
    {
        $connection = DB::connection($this->tenantManager->tenantConnection());

        Schema::connection($connection->getName())->dropAllTables();
        $this->tables->prepareSession($connection);
        Schema::connection($connection->getName())->disableForeignKeyConstraints();

        foreach ($tables as $table) {
            foreach ($table['definition'] as $statement) {
                $connection->getPdo()->exec($statement);
            }
        }

        foreach ($tables as $name => $table) {
            $this->insertRows($connection, $name, $this->linesFromArchive($zip, $name));

            $fingerprint = $this->tables->isSkipped($name)
                ? ['rows' => 0, 'checksum' => $table['checksum']]
                : $this->tables->fingerprint($this->tables->lines($connection, $name));

            if ($fingerprint !== ['rows' => $table['rows'], 'checksum' => $table['checksum']]) {
                throw new RuntimeException("Die Tabelle {$name} stimmt nach der Übernahme nicht mit dem Original überein ({$fingerprint['rows']} statt {$table['rows']} Datensätze).");
            }
        }

        // Frische Verbindung ohne die Sondereinstellungen der Übernahme.
        DB::purge($this->tenantManager->tenantConnection());
    }

    /**
     * @param  iterable<string>  $lines
     */
    private function insertRows(Connection $connection, string $table, iterable $lines): void
    {
        $batch = [];
        $bytes = 0;

        foreach ($lines as $line) {
            $batch[] = $this->tables->row($table, $line);
            $bytes += strlen($line);

            if (count($batch) >= self::BATCH_ROWS || $bytes >= self::BATCH_BYTES) {
                $connection->table($table)->insert($batch);
                $batch = [];
                $bytes = 0;
            }
        }

        if ($batch !== []) {
            $connection->table($table)->insert($batch);
        }
    }

    /**
     * @return Generator<int, string>
     */
    private function linesFromArchive(ZipArchive $zip, string $table): Generator
    {
        $stream = $this->stream($zip, 'tables/'.$table);

        while (($line = fgets($stream)) !== false) {
            yield rtrim($line, "\n");
        }

        fclose($stream);
    }

    /**
     * @param  array<string, string>  $files
     */
    private function importFiles(ZipArchive $zip, array $files, Tenant $tenant): void
    {
        File::deleteDirectory($tenant->storagePath());
        File::ensureDirectoryExists($tenant->storagePath('private'));
        File::ensureDirectoryExists($tenant->storagePath('branding'));

        foreach ($files as $name => $checksum) {
            $target = $tenant->storagePath(Str::after($name, 'files/'));
            File::ensureDirectoryExists(dirname($target));

            $stream = $this->stream($zip, $name);
            $written = file_put_contents($target, $stream);
            fclose($stream);

            if ($written === false || hash_file('sha256', $target) !== $checksum) {
                throw new RuntimeException("Die Datei {$name} konnte nicht vollständig übernommen werden. Ist genug Speicherplatz frei?");
            }
        }
    }

    /**
     * @return resource
     */
    private function stream(ZipArchive $zip, string $name)
    {
        return $zip->getStream($name) ?: throw new RuntimeException("{$name} fehlt im Archiv oder ist beschädigt.");
    }

    private function migrate(): void
    {
        $exitCode = Artisan::call('migrate', [
            '--database' => $this->tenantManager->tenantConnection(),
            '--force' => true,
        ]);

        if ($exitCode !== 0) {
            throw new RuntimeException('Migrationen fehlgeschlagen: '.Artisan::output());
        }
    }

    /**
     * @param  array{name: string, email: ?string, mail_from: array{address: ?string, name: ?string}}  $club
     */
    private function adjustSettings(array $club, bool $isRehearsal): void
    {
        $setting = Setting::current();

        if (blank($setting->mail_from_address) && filled($club['mail_from']['address'])) {
            $setting->forceFill([
                'mail_from_address' => $club['mail_from']['address'],
                'mail_from_name' => $club['mail_from']['name'],
            ]);
        }

        if ($isRehearsal) {
            // Die Probekopie darf nicht auf die echten Postfächer zugreifen.
            $setting->forceFill(['imap_host' => null, 'imap_password' => null, 'smtp_host' => null, 'smtp_password' => null]);
            HomepageSetting::query()->update(['mail_posts_password' => null]);
        }

        $setting->save();
    }
}
