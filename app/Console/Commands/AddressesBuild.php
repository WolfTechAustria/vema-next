<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RuntimeException;
use ZipArchive;

/**
 * Erzeugt das mitgelieferte Adressverzeichnis neu (Entwicklung). Das BEV
 * veröffentlicht im April und im Oktober neue Daten.
 */
class AddressesBuild extends Command
{
    protected $signature = 'addresses:build
        {register : ZIP von https://data.bev.gv.at/download/Adressregister/Adresse_Relationale_Tabellen_Stichtagsdaten.zip}
        {--target= : Zielordner (Standard: resources/postcodes)}';

    protected $description = 'Erzeugt das Adressverzeichnis aus dem Österreichischen Adressregister';

    public function handle(): int
    {
        $archive = new ZipArchive;

        if ($archive->open((string) $this->argument('register')) !== true) {
            $this->error('Das Archiv konnte nicht geöffnet werden.');

            return self::FAILURE;
        }

        if (preg_match('/\d{2}\.\d{2}\.\d{4}/', (string) $archive->getFromName('Aktualitaetsstand.txt'), $matches) !== 1) {
            $this->error('Der Stichtag fehlt im Archiv.');

            return self::FAILURE;
        }

        $streets = $this->streets($archive);
        $archive->close();

        if ($streets === []) {
            $this->error('Das Archiv enthält keine Straßen. Es wurde nichts geändert.');

            return self::FAILURE;
        }

        $collator = new \Collator('de_DE');
        $contents = $matches[0]."\n";

        $keys = array_keys($streets);
        $collator->sort($keys);

        foreach ($keys as $key) {
            $contents .= $key."\t".$this->compactNumbers(array_keys($streets[$key]))."\n";
        }

        $target = $this->option('target') ?: resource_path('postcodes');
        File::ensureDirectoryExists($target);
        File::put($target.'/at-addresses.tsv', $contents);

        $this->line('at-addresses.tsv: '.count($streets).' Straßen, Stichtag '.$matches[0]);

        return self::SUCCESS;
    }

    /**
     * @return array<string, array<int|string, true>> „Straße, PLZ, Ortschaft“ (Tab) => Hausnummern als Schlüssel
     */
    private function streets(ZipArchive $archive): array
    {
        $names = [];

        foreach ($this->rows($archive, 'STRASSE.csv', ['SKZ', 'STRASSENNAME', 'ZUSTELLORT']) as [$id, $name, $locality]) {
            $names[$id] = [$this->clean($name), $this->clean($locality)];
        }

        $streets = [];

        foreach ($this->rows($archive, 'ADRESSE.csv', ['PLZ', 'SKZ', 'HNR_ADR_ZUSAMMEN']) as [$zip, $id, $number]) {
            [$name, $locality] = $names[$id] ?? ['', ''];

            if (preg_match('/^\d{4}$/', $zip) === 1 && $name !== '') {
                $streets[$name."\t".$zip."\t".$locality][str_replace([',', ':'], ' ', $this->clean($number))] = true;
            }
        }

        return $streets;
    }

    private function clean(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $value));
    }

    /**
     * Fortlaufende Hausnummern zusammenfassen: 1, 2, 3, 3a wird „1:3,3a“.
     *
     * @param  list<int|string>  $numbers
     */
    private function compactNumbers(array $numbers): string
    {
        $plain = array_filter($numbers, is_int(...));
        $other = array_filter($numbers, is_string(...));
        sort($plain);
        sort($other, SORT_NATURAL);

        $ranges = [];

        foreach ($plain as $number) {
            $last = array_key_last($ranges);

            if ($last !== null && $ranges[$last][1] === $number - 1) {
                $ranges[$last][1] = $number;
            } else {
                $ranges[] = [$number, $number];
            }
        }

        $ranges = array_map(fn (array $range) => $range[0] === $range[1] ? (string) $range[0] : $range[0].':'.$range[1], $ranges);

        return implode(',', array_filter([...$ranges, ...$other], fn (string $entry) => $entry !== ''));
    }

    /**
     * @param  list<string>  $columns
     * @return \Generator<int, list<string>>
     */
    private function rows(ZipArchive $archive, string $file, array $columns): \Generator
    {
        $stream = $archive->getStream($file) ?: throw new RuntimeException($file.' fehlt im Archiv.');
        $header = fgetcsv($stream, null, ';', '"', '') ?: [];
        $header = array_map(fn (?string $column) => trim((string) $column, "\u{FEFF}\""), $header);
        $positions = array_map(fn (string $column) => array_search($column, $header, true), $columns);

        if (in_array(false, $positions, true)) {
            throw new RuntimeException($file.' hat einen unerwarteten Aufbau.');
        }

        while (($row = fgetcsv($stream, null, ';', '"', '')) !== false) {
            yield array_map(fn (int|string|false $position) => (string) ($row[$position] ?? ''), $positions);
        }

        fclose($stream);
    }
}
