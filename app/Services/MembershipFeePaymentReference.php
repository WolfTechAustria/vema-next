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
    public function for(MembershipFeeEntry $entry): string
    {
        $year = $entry->year?->year ?? $entry->year()->value('year');

        return sprintf('MB%d-%05d', $year, $entry->entryID);
    }

    /**
     * Findet eine Referenz im Verwendungszweck – auch wenn die Bank sie
     * zerlegt oder umformatiert („MB 2026 00042“, „mb2026-42“) – und liefert
     * die entryID, sofern Beitrag und Jahr zusammenpassen.
     */
    public function parse(?string $text): ?int
    {
        if ($text === null || ! preg_match_all('/MB\s*[-\/]?\s*(20\d{2})\s*[-\/]?\s*(\d{1,7})(?!\d)/i', $text, $matches, PREG_SET_ORDER)) {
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
}
