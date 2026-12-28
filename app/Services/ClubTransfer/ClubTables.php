<?php

namespace App\Services\ClubTransfer;

use App\Models\BankTransaction;
use Generator;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Liest und schreibt die Tabellen eines Vereins für den Umzug in eine andere
 * Installation. Werte, die am APP_KEY hängen, werden beim Lesen entschlüsselt
 * und beim Schreiben mit dem Schlüssel der Zielinstallation neu verschlüsselt.
 */
class ClubTables
{
    /**
     * Zusätzlich zu den Infrastruktur-Tabellen: Push-Anmeldungen gelten nur
     * für den VAPID-Schlüssel der alten Installation.
     */
    private const SKIPPED_TABLES = ['tb_push_subscriptions'];

    private const IBAN_TABLE = 'tb_bank_transactions';

    /**
     * @var array<string, list<string>>|null
     */
    private ?array $encryptedColumns = null;

    /**
     * @return list<string>
     */
    public function names(Connection $connection): array
    {
        if ($connection->getDriverName() === 'sqlite') {
            $rows = $connection->select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
        } else {
            $rows = $connection->select(
                "SELECT TABLE_NAME AS name FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME",
                [$connection->getDatabaseName()]
            );
        }

        return array_column($rows, 'name');
    }

    /**
     * Anweisungen, die die Tabelle genauso wieder anlegen.
     *
     * @return list<string>
     */
    public function definition(Connection $connection, string $table): array
    {
        if ($connection->getDriverName() === 'sqlite') {
            return array_column($connection->select(
                "SELECT sql FROM sqlite_master WHERE tbl_name = ? AND type IN ('table', 'index') AND sql IS NOT NULL ORDER BY type DESC",
                [$table]
            ), 'sql');
        }

        $row = (array) $connection->selectOne('SHOW CREATE TABLE `'.str_replace('`', '``', $table).'`');

        return [$row['Create Table']];
    }

    /**
     * Nur die Struktur übernehmen, nicht den Inhalt.
     */
    public function isSkipped(string $table): bool
    {
        return in_array($table, [...config('demo.excluded_tables', []), ...self::SKIPPED_TABLES], true);
    }

    /**
     * Zeilen der Tabelle, entschlüsselt und je als eine Zeile JSON.
     *
     * @return Generator<int, string>
     */
    public function lines(Connection $connection, string $table): Generator
    {
        $encrypted = $this->encryptedColumns()[$table] ?? [];

        foreach ($connection->table($table)->cursor() as $row) {
            $row = (array) $row;

            foreach ($encrypted as $column) {
                if (filled($row[$column] ?? null)) {
                    try {
                        $row[$column] = Crypt::decryptString($row[$column]);
                    } catch (DecryptException) {
                        throw new RuntimeException("Ein Wert in {$table}.{$column} lässt sich mit dem APP_KEY dieser Installation nicht entschlüsseln (Datensatz ".reset($row).').');
                    }
                }
            }

            if ($table === self::IBAN_TABLE) {
                unset($row['debtor_iban_hash']);
            }

            yield $this->encode($row);
        }
    }

    /**
     * Gegenstück zu lines(): Zeile für die Zielinstallation.
     *
     * @return array<string, mixed>
     */
    public function row(string $table, string $line): array
    {
        $row = array_map(
            fn (mixed $value): mixed => is_array($value) ? base64_decode($value['base64']) : $value,
            json_decode($line, true, flags: JSON_THROW_ON_ERROR)
        );

        if ($table === self::IBAN_TABLE) {
            $row['debtor_iban_hash'] = BankTransaction::ibanHash($row['debtor_iban'] ?? null);
        }

        foreach ($this->encryptedColumns()[$table] ?? [] as $column) {
            if (filled($row[$column] ?? null)) {
                $row[$column] = Crypt::encryptString($row[$column]);
            }
        }

        return $row;
    }

    /**
     * Anzahl und Prüfsumme der Zeilen, unabhängig von ihrer Reihenfolge.
     *
     * @param  iterable<string>  $lines
     * @return array{rows: int, checksum: string}
     */
    public function fingerprint(iterable $lines): array
    {
        $rows = 0;
        $checksum = str_repeat("\0", 32);

        foreach ($lines as $line) {
            $rows++;
            $checksum ^= hash('sha256', $line, true);
        }

        return ['rows' => $rows, 'checksum' => bin2hex($checksum)];
    }

    /**
     * Zeitzone und Sonderfälle der Altdaten (0000-00-00, ID 0) unverändert übertragen.
     */
    public function prepareSession(Connection $connection): void
    {
        if ($connection->getDriverName() !== 'sqlite') {
            $connection->statement("SET SESSION time_zone = '+00:00'");
            $connection->statement("SET SESSION sql_mode = 'NO_AUTO_VALUE_ON_ZERO'");
        }
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function encode(array $row): string
    {
        return json_encode(array_map(
            fn (mixed $value): mixed => is_string($value) && ! mb_check_encoding($value, 'UTF-8') ? ['base64' => base64_encode($value)] : $value,
            $row
        ), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
    }

    /**
     * Aus den Casts der Models, damit neue verschlüsselte Felder nicht vergessen werden.
     *
     * @return array<string, list<string>>
     */
    private function encryptedColumns(): array
    {
        if ($this->encryptedColumns !== null) {
            return $this->encryptedColumns;
        }

        $this->encryptedColumns = [];

        foreach (File::files(app_path('Models')) as $file) {
            $class = 'App\\Models\\'.$file->getFilenameWithoutExtension();

            if (! is_subclass_of($class, Model::class)) {
                continue;
            }

            $model = new $class;
            $columns = array_keys(array_filter(
                $model->getCasts(),
                fn (string $cast): bool => Str::startsWith($cast, 'encrypted')
            ));

            if ($columns !== []) {
                $this->encryptedColumns[$model->getTable()] = $columns;
            }
        }

        return $this->encryptedColumns;
    }
}
