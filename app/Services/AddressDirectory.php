<?php

namespace App\Services;

/**
 * Mitgelieferte Adressen für Österreich samt Hausnummern
 * (resources/postcodes/at-addresses.tsv, erzeugt mit addresses:build). Es
 * wird nichts online abgefragt.
 *
 * Aufbau der Datei: erste Zeile Stichtag, danach je Zeile
 * Straße, PLZ, Ortschaft, Hausnummern („1:8,8a,9“ steht für 1 bis 8, 8a, 9).
 */
class AddressDirectory
{
    public const MAX_RESULTS = 8;

    private const MIN_LENGTH = 3;

    private const HOUSE_NUMBER = '\d{1,4}(?:\s?\pL(?!\pL))?(?:\s?[-\/]\s?\w+)*';

    private static ?string $contents = null;

    public function __construct(private PostcodeDirectory $postcodes) {}

    /**
     * Adressen zu einer Eingabe wie „Embach 5“ oder „Dorfstraße 12, Bad
     * Häring“. Adressen in der Nähe von $nearZip stehen vorne.
     *
     * @return list<array{street: string, zip: string, city: string, detail: ?string}>
     */
    public function search(string $input, string $nearZip = ''): array
    {
        foreach ($this->interpretations($input) as [$street, $number, $area]) {
            $matches = $this->matches($street, $area);

            if ($number !== '') {
                $matches = $this->withHouseNumber($matches, $number);
            }

            if ($matches !== []) {
                return $this->results($matches, $street, $number, $nearZip);
            }
        }

        return [];
    }

    /**
     * Vorgeschriebener Quellenhinweis samt Stichtag der Daten.
     */
    public function attribution(): string
    {
        return '© Österreichisches Adressregister, Stichtagsdaten vom '.strtok($this->contents(), "\n");
    }

    /**
     * Mögliche Lesarten der Eingabe, die wahrscheinlichste zuerst. Zahlen
     * können auch zum Straßennamen gehören („Straße des 12. Februar“).
     *
     * @return list<array{string, string, string}> Straße, Hausnummer, Ort oder PLZ
     */
    private function interpretations(string $input): array
    {
        $input = trim((string) preg_replace('/\s+/u', ' ', $input));
        [$address, $area] = array_map(trim(...), [...explode(',', $input, 2), '']);
        $interpretations = [];

        if (preg_match('/^(.+?) ('.self::HOUSE_NUMBER.')(?: (.+))?$/u', $address, $parts) === 1) {
            $rest = trim(($parts[3] ?? '').' '.$area);

            // „Dorfstraße 6323“: eine Postleitzahl, keine Hausnummer.
            if ($this->postcodes->places(PostcodeDirectory::AUSTRIA, $parts[2]) !== []) {
                $interpretations[] = [$parts[1], '', trim($parts[2].' '.$rest)];
            }

            $interpretations[] = [$parts[1], $parts[2], $rest];
        }

        if (preg_match('/^(.+) ('.self::HOUSE_NUMBER.')$/u', $address, $parts) === 1) {
            $interpretations[] = [$parts[1], $parts[2], $area];
        }

        $interpretations[] = [$address, '', $area];

        $words = explode(' ', $address);

        for ($length = count($words) - 1; $length > 0; $length--) {
            $interpretations[] = [
                implode(' ', array_slice($words, 0, $length)),
                '',
                trim(implode(' ', array_slice($words, $length)).' '.$area),
            ];
        }

        return array_values(array_filter(
            $interpretations,
            fn (array $interpretation) => mb_strlen($interpretation[0]) >= self::MIN_LENGTH
        ));
    }

    /**
     * @return list<array{street: string, zip: string, city: string, locality: string, numbers: string}>
     */
    private function matches(string $street, string $area): array
    {
        // Kurze Eingaben nur am Anfang suchen, sonst passt fast jede Straße.
        $prefix = mb_strlen($street) > self::MIN_LENGTH ? '(?:[^\t\n]*[ .\-])?' : '';
        $pattern = '/^('.$prefix.$this->pattern($street).'[^\t\n]*)\t(\d{4})\t([^\t\n]*)\t(.*)$/imu';
        preg_match_all($pattern, $this->contents(), $rows, PREG_SET_ORDER);

        $areaWords = $area === '' ? [] : preg_split('/[\s,]+/u', $area, flags: PREG_SPLIT_NO_EMPTY);
        $matches = [];

        foreach ($rows as [, $name, $zip, $locality, $numbers]) {
            $city = $this->postcodes->uniquePlace(PostcodeDirectory::AUSTRIA, $zip) ?? $locality;

            foreach ($areaWords ?: [] as $word) {
                $found = ctype_digit($word)
                    ? str_starts_with($zip, $word)
                    : preg_match('/(?:^|[ .\-\/])'.$this->pattern($word).'/iu', $city.' '.$locality) === 1;

                if (! $found) {
                    continue 2;
                }
            }

            $matches[] = ['street' => $name, 'zip' => $zip, 'city' => $city, 'locality' => $locality, 'numbers' => $numbers];
        }

        return $matches;
    }

    /**
     * Nur Straßen, in denen es die Hausnummer gibt. Kennt das Verzeichnis sie
     * nirgends (z. B. Neubau), bleiben alle Straßen im Ergebnis.
     *
     * @param  list<array{street: string, zip: string, city: string, locality: string, numbers: string}>  $matches
     * @return list<array{street: string, zip: string, city: string, locality: string, numbers: string}>
     */
    private function withHouseNumber(array $matches, string $number): array
    {
        $number = mb_strtolower(str_replace(' ', '', $number));
        $building = (string) preg_replace('/[-\/].*$/u', '', $number);

        $existing = array_values(array_filter(
            $matches,
            fn (array $match) => $this->hasNumber($match['numbers'], $number) || $this->hasNumber($match['numbers'], $building)
        ));

        return $existing ?: $matches;
    }

    private function hasNumber(string $numbers, string $number): bool
    {
        foreach (explode(',', $numbers) as $entry) {
            [$from, $to] = [...explode(':', $entry, 2), null];

            if ($to === null ? mb_strtolower(str_replace(' ', '', $from)) === $number : ctype_digit($number) && $number >= $from && $number <= $to) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  non-empty-list<array{street: string, zip: string, city: string, locality: string, numbers: string}>  $matches
     * @return list<array{street: string, zip: string, city: string, detail: ?string}>
     */
    private function results(array $matches, string $street, string $number, string $nearZip): array
    {
        $startsWith = '/^'.$this->pattern($street).'/iu';
        $exact = '/^'.$this->pattern($street).'$/iu';

        $ranked = array_map(fn (array $match) => [
            preg_match($startsWith, $match['street']) === 1 ? 0 : 1,
            preg_match($exact, $match['street']) === 1 ? 0 : 1,
            -$this->commonDigits($match['zip'], $nearZip),
            abs((int) $match['zip'] - (int) $nearZip),
            $match['street'],
            $match,
        ], $matches);

        sort($ranked);

        $matches = array_column(array_slice($ranked, 0, self::MAX_RESULTS), 5);
        $sameAddress = array_count_values(array_map(fn (array $match) => $match['street'].$match['zip'], $matches));

        return array_map(fn (array $match) => [
            'street' => trim($match['street'].' '.$number),
            'zip' => $match['zip'],
            'city' => $match['city'],
            'detail' => $sameAddress[$match['street'].$match['zip']] > 1 ? $match['locality'] : null,
        ], $matches);
    }

    private function commonDigits(string $zip, string $other): int
    {
        return strspn($zip ^ $other, "\0");
    }

    /**
     * Suchmuster, das „Hauptstr.“, „hauptstrasse“ und „Haupt-Straße“ sowie
     * ae/ä, oe/ö und ue/ü gleich behandelt.
     */
    private function pattern(string $text): string
    {
        $text = str_replace(['ß', '-', 'ä', 'ö', 'ü'], ['ss', ' ', 'ae', 'oe', 'ue'], mb_strtolower($text));
        $text = (string) preg_replace(['/str\.(?=\s|$)/u', '/\s+/u'], ['strasse', ' '], $text);

        return strtr(preg_quote($text, '/'), [
            'strasse' => '(?:stra(?:ß|ss)e|str\.)',
            'ss' => '(?:ß|ss)',
            'ae' => '(?:ae|ä)',
            'oe' => '(?:oe|ö)',
            'ue' => '(?:ue|ü)',
            ' ' => '[ \-]',
        ]);
    }

    private function contents(): string
    {
        return self::$contents ??= (string) file_get_contents(resource_path('postcodes/at-addresses.tsv'));
    }
}
