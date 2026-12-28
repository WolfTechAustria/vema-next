<?php

namespace App\Services\ClubTransfer;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Packt Datenbank und Dateien eines Vereins in ein verschlüsseltes Archiv, mit
 * dem er auf die Plattform umziehen kann ("tenants:import").
 */
class ClubExporter
{
    public const FORMAT = 1;

    public function __construct(private ClubTables $tables) {}

    /**
     * @return array{tables: int, rows: int, files: int}
     */
    public function export(string $archivePath, string $password): array
    {
        if (! ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256, true)) {
            throw new RuntimeException('Die PHP-Erweiterung zip kann auf diesem Server keine verschlüsselten Archive schreiben.');
        }

        $workDirectory = $archivePath.'-'.Str::lower(Str::random(8));
        File::ensureDirectoryExists($workDirectory, 0700);

        $zip = new ZipArchive;

        if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            File::deleteDirectory($workDirectory);

            throw new RuntimeException("Das Archiv {$archivePath} kann nicht angelegt werden.");
        }

        try {
            $manifest = [
                'format' => self::FORMAT,
                'created_at' => now()->toIso8601String(),
                'driver' => DB::connection()->getDriverName(),
                'migrations' => DB::table('migrations')->orderBy('id')->pluck('migration')->all(),
                'club' => $this->club(),
                'tables' => $this->addTables($zip, $workDirectory, $password),
                'files' => $this->addFiles($zip, $password),
            ];

            $zip->addFromString('manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR));
            $zip->setEncryptionName('manifest.json', ZipArchive::EM_AES_256, $password);

            if (! $zip->close()) {
                throw new RuntimeException('Das Archiv konnte nicht geschrieben werden. Ist genug Speicherplatz frei?');
            }

            @chmod($archivePath, 0600);
        } catch (\Throwable $exception) {
            // Unvollständiges Archiv nicht liegen lassen.
            @$zip->unchangeAll();
            @$zip->close();
            File::delete($archivePath);

            throw $exception;
        } finally {
            File::deleteDirectory($workDirectory);
        }

        return [
            'tables' => count($manifest['tables']),
            'rows' => array_sum(array_column($manifest['tables'], 'rows')),
            'files' => count($manifest['files']),
        ];
    }

    /**
     * @return array{name: string, email: ?string, mail_from: array{address: ?string, name: ?string}}
     */
    private function club(): array
    {
        $setting = Setting::current();

        return [
            'name' => (string) $setting->name,
            'email' => $setting->email,
            // Kann hier auch nur in der .env stehen.
            'mail_from' => [
                'address' => $setting->mail_from_address ?: config('mail.from.address'),
                'name' => $setting->mail_from_name ?: config('mail.from.name'),
            ],
        ];
    }

    /**
     * @return array<string, array{definition: list<string>, rows: int, checksum: string}>
     */
    private function addTables(ZipArchive $zip, string $workDirectory, string $password): array
    {
        $connection = DB::connection();
        $this->tables->prepareSession($connection);

        // In einer Transaktion, damit alle Tabellen denselben Stand zeigen.
        return $connection->transaction(function () use ($connection, $zip, $workDirectory, $password): array {
            $result = [];

            foreach ($this->tables->names($connection) as $index => $table) {
                $path = $workDirectory.DIRECTORY_SEPARATOR.$index;
                $handle = fopen($path, 'wb') ?: throw new RuntimeException("{$path} kann nicht geschrieben werden.");

                $lines = function () use ($connection, $table, $handle) {
                    foreach ($this->tables->isSkipped($table) ? [] : $this->tables->lines($connection, $table) as $line) {
                        if (fwrite($handle, $line."\n") === false) {
                            throw new RuntimeException('Zu wenig Speicherplatz für das Archiv.');
                        }

                        yield $line;
                    }
                };

                $result[$table] = [
                    'definition' => $this->tables->definition($connection, $table),
                    ...$this->tables->fingerprint($lines()),
                ];

                fclose($handle);
                $this->addFile($zip, $path, 'tables/'.$table, $password);
            }

            return $result;
        });
    }

    /**
     * @return array<string, string> Pfad im Archiv => SHA-256
     */
    private function addFiles(ZipArchive $zip, string $password): array
    {
        $result = [];

        foreach (['private' => 'local', 'branding' => 'branding'] as $folder => $disk) {
            $root = (string) config("filesystems.disks.{$disk}.root");

            if (! File::isDirectory($root)) {
                continue;
            }

            foreach (File::allFiles($root, true) as $file) {
                $relative = str_replace('\\', '/', $file->getRelativePathname());

                if (Str::startsWith($relative, 'livewire-tmp/') || $relative === '.gitignore') {
                    continue;
                }

                $name = "files/{$folder}/{$relative}";
                $this->addFile($zip, $file->getPathname(), $name, $password);
                $result[$name] = hash_file('sha256', $file->getPathname()) ?: throw new RuntimeException("{$relative} kann nicht gelesen werden.");
            }
        }

        return $result;
    }

    private function addFile(ZipArchive $zip, string $path, string $name, string $password): void
    {
        if (! $zip->addFile($path, $name) || ! $zip->setEncryptionName($name, ZipArchive::EM_AES_256, $password)) {
            throw new RuntimeException("{$name} kann nicht ins Archiv aufgenommen werden.");
        }
    }
}
