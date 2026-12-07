<?php

namespace App\Services\BankStatements;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Throwable;

/**
 * Liest den CSV-Export des Online-Bankings (George, ELBA, Sparkasse …).
 * Trennzeichen und Kodierung werden erkannt, die Spalten über eine
 * Zuordnung bestimmt, die VEMA aus der Kopfzeile vorschlägt.
 */
class CsvParser
{
    public const FIELDS = [
        'date' => 'Buchungsdatum',
        'amount' => 'Betrag',
        'name' => 'Auftraggeber',
        'iban' => 'IBAN Auftraggeber',
        'text' => 'Verwendungszweck',
        'reference' => 'Zahlungsreferenz',
    ];

    /**
     * Typische Spaltenüberschriften je Feld (klein geschrieben, ohne Sonderzeichen).
     */
    private const HEADER_HINTS = [
        'date' => ['buchungsdatum', 'buchungstag', 'datum', 'valutadatum', 'valuta', 'bookingdate', 'date'],
        'amount' => ['betrag', 'amount', 'umsatz', 'betrageur'],
        'name' => ['partnername', 'auftraggeber', 'zahlungspflichtiger', 'name', 'empfaengerauftraggeber', 'beguenstigterauftraggeber', 'partner'],
        'iban' => ['partneriban', 'iban', 'ibanauftraggeber', 'kontonummer', 'auftraggeberiban'],
        'text' => ['verwendungszweck', 'buchungsdetails', 'buchungstext', 'umsatztext', 'text', 'details'],
        'reference' => ['zahlungsreferenz', 'referenz', 'endtoendreferenz', 'kundenreferenz'],
    ];

    /**
     * @return array{headers: list<string>, rows: list<list<string>>, hasHeader: bool}
     */
    public function read(string $content): array
    {
        $content = $this->toUtf8($content);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $lines = array_values(array_filter(preg_split('/\r\n|\r|\n/', $content) ?: [], fn (string $line) => trim($line) !== ''));

        if ($lines === []) {
            throw new InvalidArgumentException('Die CSV-Datei ist leer.');
        }

        $delimiter = $this->delimiter($lines[0]);
        $rows = array_map(fn (string $line) => array_map('trim', str_getcsv($line, $delimiter, '"', '')), $lines);

        $hasHeader = ! $this->looksLikeDate($rows[0][0] ?? '');
        $headers = $hasHeader
            ? array_map(fn ($header, $index) => $header !== '' ? $header : 'Spalte '.($index + 1), $rows[0], array_keys($rows[0]))
            : array_map(fn ($index) => 'Spalte '.($index + 1), array_keys($rows[0]));

        return [
            'headers' => array_values($headers),
            'rows' => array_values($hasHeader ? array_slice($rows, 1) : $rows),
            'hasHeader' => $hasHeader,
        ];
    }

    /**
     * Schlägt anhand der Kopfzeile (und notfalls der Daten) eine Zuordnung vor.
     *
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     * @return array<string, int|null>
     */
    public function guessMapping(array $headers, array $rows = []): array
    {
        $normalized = array_map(fn (string $header) => preg_replace('/[^a-z]/', '', strtr(mb_strtolower($header), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss'])), $headers);
        $mapping = array_fill_keys(array_keys(self::FIELDS), null);

        foreach (self::HEADER_HINTS as $field => $hints) {
            foreach ($hints as $hint) {
                foreach ($normalized as $index => $header) {
                    if ($header === $hint && ! in_array($index, $mapping, true)) {
                        $mapping[$field] = $index;

                        continue 3;
                    }
                }
            }

            foreach ($hints as $hint) {
                foreach ($normalized as $index => $header) {
                    if (str_contains($header, $hint) && ! in_array($index, $mapping, true)) {
                        $mapping[$field] = $index;

                        continue 3;
                    }
                }
            }
        }

        // Ohne Kopfzeile: Datum = erste Datumsspalte, Betrag = erste Zahlenspalte, Text = längste Spalte.
        $sample = $rows[0] ?? [];

        if ($mapping['date'] === null) {
            foreach ($sample as $index => $value) {
                if ($this->looksLikeDate($value)) {
                    $mapping['date'] = $index;
                    break;
                }
            }
        }

        if ($mapping['amount'] === null) {
            foreach ($sample as $index => $value) {
                if ($index !== $mapping['date'] && preg_match('/^[+-]?[\d.\s]*\d,\d{2}$|^[+-]?\d+\.\d{2}$/', $value)) {
                    $mapping['amount'] = $index;
                    break;
                }
            }
        }

        if ($mapping['text'] === null && $sample !== []) {
            $lengths = array_map('mb_strlen', $sample);
            arsort($lengths);
            $longest = array_key_first($lengths);
            $mapping['text'] = in_array($longest, $mapping, true) ? null : $longest;
        }

        return $mapping;
    }

    /**
     * @param  list<list<string>>  $rows
     * @param  array<string, int|null>  $mapping
     * @return list<BankPayment>
     */
    public function payments(array $rows, array $mapping): array
    {
        if (($mapping['date'] ?? null) === null || ($mapping['amount'] ?? null) === null) {
            throw new InvalidArgumentException('Bitte die Spalten für Buchungsdatum und Betrag zuordnen.');
        }

        $payments = [];

        foreach ($rows as $row) {
            $date = $this->date($row[$mapping['date']] ?? '');
            $amount = $this->amount($row[$mapping['amount']] ?? '');

            if ($date === null || $amount === null || $amount <= 0) {
                continue;
            }

            $column = fn (string $field) => isset($mapping[$field]) && $mapping[$field] !== null ? trim((string) ($row[$mapping[$field]] ?? '')) : '';

            $payments[] = new BankPayment(
                $date,
                $amount,
                $column('name') ?: null,
                $column('iban') ?: null,
                trim(implode(' ', array_unique(array_filter([$column('text'), $column('reference')])))),
            );
        }

        return $payments;
    }

    public function amount(string $value): ?float
    {
        $value = str_replace(["\u{00A0}", ' ', '€', 'EUR'], '', trim($value));

        if ($value === '' || ! preg_match('/^[+-]?[\d.,]+$/', $value)) {
            return null;
        }

        $lastComma = strrpos($value, ',');
        $lastDot = strrpos($value, '.');

        if ($lastComma !== false && ($lastDot === false || $lastComma > $lastDot)) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        } else {
            $value = str_replace(',', '', $value);
        }

        return round((float) $value, 2);
    }

    public function date(string $value): ?CarbonImmutable
    {
        $value = trim($value);

        foreach (['d.m.Y', 'd.m.y', 'Y-m-d', 'd/m/Y', 'd.m.Y H:i', 'd.m.Y H:i:s', 'Y-m-d H:i:s'] as $format) {
            try {
                $date = CarbonImmutable::createFromFormat('!'.$format, $value);

                if ($date !== false && $date->format($format) === $value) {
                    return $date->startOfDay();
                }
            } catch (Throwable) {
                // nächstes Format probieren
            }
        }

        return null;
    }

    private function looksLikeDate(string $value): bool
    {
        return $this->date($value) !== null;
    }

    private function delimiter(string $line): string
    {
        $counts = [];

        foreach ([';', ',', "\t", '|'] as $delimiter) {
            $counts[$delimiter] = count(str_getcsv($line, $delimiter, '"', ''));
        }

        arsort($counts);

        return (string) array_key_first($counts);
    }

    private function toUtf8(string $content): string
    {
        if (mb_check_encoding($content, 'UTF-8')) {
            return $content;
        }

        return mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
    }
}
