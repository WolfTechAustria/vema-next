<?php

namespace App\Services;

use App\Models\MembershipFeeEntry;

/**
 * Zahlungsreferenz eines Mitgliedsbeitrags, z. B. „MB2026-00042“. Sie steht
 * als Verwendungszweck auf Vorschreibung und Erinnerung und ordnet
 * Überweisungen beim Kontoauszug-Abgleich eindeutig zu.
 */
class MembershipFeePaymentReference
{
    private const PATTERN = '/MB\s*[-\/]?\s*(20\d{2})\s*[-\/]?\s*(\d{1,7})(?!\d)/i';

    public function for(MembershipFeeEntry $entry): string
    {
        $year = $entry->year?->year ?? $entry->year()->value('year');

        return $this->format((int) $year, $entry->entryID);
    }

    /**
     * Passt ein Suchtext zu dieser Referenz? Erkennt die ganze
     * Referenz in jeder Schreibweise und Teile davon („MB2026-000“, „00042“,
     * „42“). Ohne Ziffer trifft nichts, damit „mb“ nur nach Namen sucht.
     */
    public function matches(string $reference, string $search): bool
    {
        if (preg_match(self::PATTERN, $search, $match) && $this->format((int) $match[1], (int) $match[2]) === $reference) {
            return true;
        }

        $needle = strtoupper((string) preg_replace('/[\s\-\/]+/', '', $search));

        if (! preg_match('/^(MB)?\d+$/', $needle)) {
            return false;
        }

        $reference = str_replace('-', '', $reference);

        if (str_starts_with($needle, 'MB')) {
            return str_starts_with($reference, $needle);
        }

        return str_contains(substr($reference, 6), $needle)
            || (strlen($needle) > 4 && str_starts_with(substr($reference, 2), $needle));
    }

    /**
     * Findet eine Referenz im Verwendungszweck – auch wenn die Bank sie
     * zerlegt oder umformatiert („MB 2026 00042“, „mb2026-42“) – und liefert
     * die entryID, sofern Beitrag und Jahr zusammenpassen.
     */
    public function parse(?string $text): ?int
    {
        if ($text === null || ! preg_match_all(self::PATTERN, $text, $matches, PREG_SET_ORDER)) {
            return null;
        }

        foreach ($matches as [, $year, $entryId]) {
            $entry = MembershipFeeEntry::query()->with('year')->find((int) $entryId);

            if ($entry && (int) $entry->year?->year === (int) $year) {
                return $entry->entryID;
            }
        }

        return null;
    }

    public function format(int $year, int $entryId): string
    {
        return sprintf('MB%d-%05d', $year, $entryId);
    }
}
