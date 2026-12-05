<?php

namespace App\Exports;

use App\Models\MembershipFeeEntry;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * Beitragsliste eines Jahres als Excel-Tabelle (so gefiltert wie am Bildschirm).
 */
class MembershipFeesExport implements FromArray, ShouldAutoSize, WithHeadings
{
    /**
     * @param  Collection<int, MembershipFeeEntry>  $entries  mit member.emails, year und prescriptions
     */
    public function __construct(private Collection $entries) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['Nachname', 'Vorname', 'E-Mail', 'Betrag', 'Status', 'Bezahlt am', 'Zahlungsart', 'Vorschreibung', 'Erinnerungen', 'Letzte Erinnerung', 'Notiz'];
    }

    /**
     * @return list<list<int|float|string|null>>
     */
    public function array(): array
    {
        return $this->entries
            ->map(function (MembershipFeeEntry $entry) {
                $sent = $entry->prescriptions->whereNotNull('sent_at');
                $prescription = $sent->where('type', 'prescription')->sortByDesc('sent_at')->first();
                $reminders = $sent->where('type', 'reminder');
                $amount = $entry->amount ?? $entry->year?->default_amount;

                return [
                    $entry->member?->surname,
                    $entry->member?->name,
                    $entry->member?->emails->first()?->email,
                    $amount !== null ? (float) $amount : null,
                    match ($entry->status) {
                        'paid' => 'Bezahlt',
                        'exempt' => 'Befreit',
                        default => 'Offen',
                    },
                    $entry->paid_at?->format('d.m.Y'),
                    $entry->payment_method === 'sepa' ? 'Lastschrift' : null,
                    $prescription
                        ? $prescription->sent_at->format('d.m.Y').' ('.($prescription->delivery_method === 'post' ? 'Post' : 'E-Mail').')'
                        : null,
                    $reminders->count(),
                    $reminders->sortByDesc('sent_at')->first()?->sent_at->format('d.m.Y'),
                    $entry->note,
                ];
            })
            ->values()
            ->all();
    }
}
