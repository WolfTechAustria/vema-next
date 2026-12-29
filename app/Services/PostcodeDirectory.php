<?php

namespace App\Services;

/**
 * Mitgeliefertes Postleitzahlen-Verzeichnis für Österreich und Deutschland
 * (resources/postcodes, erzeugt mit postcodes:build). Es wird nichts online
 * abgefragt.
 *
 * Quellen: RTR-GmbH – data.rtr.at (Österreich), GeoNames – geonames.org,
 * CC BY 4.0 (Deutschland).
 */
class PostcodeDirectory
{
    public const AUSTRIA = 'Österreich';

    public const GERMANY = 'Deutschland';

    private const FILES = [
        self::AUSTRIA => 'at.tsv',
        self::GERMANY => 'de.tsv',
    ];

    private const DIGITS = [
        self::AUSTRIA => 4,
        self::GERMANY => 5,
    ];

    /** @var array<string, string> Land => Dateiinhalt */
    private static array $contents = [];

    /**
     * Stellen der Postleitzahl oder null, wenn das Land nicht im Verzeichnis ist.
     */
    public function digits(string $country): ?int
    {
        return self::DIGITS[$country] ?? null;
    }

    /**
     * Alle Orte zu einer Postleitzahl.
     *
     * @return list<string>
     */
    public function places(string $country, string $zip): array
    {
        $digits = $this->digits($country);

        if ($digits === null || preg_match('/^\d{'.$digits.'}$/', $zip) !== 1) {
            return [];
        }

        self::$contents[$country] ??= (string) file_get_contents(resource_path('postcodes/'.self::FILES[$country]));

        if (preg_match('/^'.$zip.'\t(.+)$/m', self::$contents[$country], $matches) !== 1) {
            return [];
        }

        return explode('|', trim($matches[1]));
    }

    /**
     * Der Ort, wenn die Postleitzahl nur zu einem einzigen gehört.
     */
    public function uniquePlace(string $country, string $zip): ?string
    {
        $places = $this->places($country, $zip);

        return count($places) === 1 ? $places[0] : null;
    }
}
