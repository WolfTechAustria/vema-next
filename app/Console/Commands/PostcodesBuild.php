<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Erzeugt das mitgelieferte Postleitzahlen-Verzeichnis neu (Entwicklung).
 */
class PostcodesBuild extends Command
{
    protected $signature = 'postcodes:build
        {austria : plz.json von https://data.rtr.at/api/v1/tables/plz.json}
        {germany : DE.txt aus https://download.geonames.org/export/zip/DE.zip}
        {--target= : Zielordner (Standard: resources/postcodes)}';

    protected $description = 'Erzeugt das Postleitzahlen-Verzeichnis aus den Quelldateien von RTR und GeoNames';

    public function handle(): int
    {
        $target = $this->option('target') ?: resource_path('postcodes');

        $directories = [
            'at.tsv' => $this->austria((string) $this->argument('austria')),
            'de.tsv' => $this->germany((string) $this->argument('germany')),
        ];

        if (in_array([], $directories, true)) {
            $this->error('Mindestens eine Quelldatei enthält keine Postleitzahlen. Es wurde nichts geändert.');

            return self::FAILURE;
        }

        File::ensureDirectoryExists($target);

        foreach ($directories as $file => $places) {
            File::put($target.'/'.$file, $this->lines($places));
            $this->line($file.': '.count($places).' Postleitzahlen');
        }

        return self::SUCCESS;
    }

    /**
     * Nur gültige Postleitzahlen, an die zugestellt wird.
     *
     * @return array<int|string, list<string>>
     */
    private function austria(string $path): array
    {
        $places = [];

        foreach (File::json($path)['data'] ?? [] as $row) {
            $expired = $row['gueltigbis'] !== null && $row['gueltigbis'] < today()->toDateString();

            if ($row['adressierbar'] === 'Ja' && ! $expired) {
                $places[(string) $row['plz']][] = trim($row['ort']);
            }
        }

        return array_map(fn (array $names) => array_values(array_unique($names)), $places);
    }

    /**
     * @return array<int|string, list<string>>
     */
    private function germany(string $path): array
    {
        $places = [];

        foreach (File::lines($path) as $line) {
            $columns = explode("\t", $line);

            if (count($columns) > 2) {
                $places[$columns[1]][] = trim($columns[2]);
            }
        }

        return array_map(fn (array $names) => $this->withoutDistricts(array_values(array_unique($names))), $places);
    }

    /**
     * „Dresden Friedrichstadt“ entfällt, wenn auch „Dresden“ dabei ist.
     * „Hausen ob Verena“ bleibt neben „Hausen“ — das sind zwei Orte.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    private function withoutDistricts(array $names): array
    {
        return array_values(array_filter($names, function (string $name) use ($names): bool {
            foreach ($names as $city) {
                if (preg_match('/^'.preg_quote($city, '/').' \p{Lu}/u', $name) === 1) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * @param  array<int|string, list<string>>  $places
     */
    private function lines(array $places): string
    {
        ksort($places, SORT_STRING);

        $lines = '';

        foreach ($places as $zip => $names) {
            $collator = new \Collator('de_DE');
            $collator->sort($names);
            $lines .= $zip."\t".implode('|', $names)."\n";
        }

        return $lines;
    }
}
