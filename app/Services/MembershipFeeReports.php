<?php

namespace App\Services;

use App\Models\MembershipFeeEntry;
use App\Models\MembershipFeePrescription;
use App\Models\MembershipFeeYear;
use Illuminate\Support\Collection;

/**
 * Kennzahlen der Mitgliedsbeiträge: Jahresvergleich, Zahlungsarten und
 * wie viele Mitglieder erst nach einer Erinnerung bezahlen.
 */
class MembershipFeeReports
{
    public const METHOD_LABELS = [
        'transfer' => 'Überweisung (Kontoauszug)',
        'sepa' => 'SEPA-Lastschrift',
        'manual' => 'Von Hand abgehakt',
    ];

    /**
     * Ein Eintrag je Beitragsjahr, neuestes zuerst.
     *
     * @return list<array{year: MembershipFeeYear, total: array{count: int, amount: float}, paid: array{count: int, amount: float}, open: array{count: int, amount: float}, exempt: array{count: int, amount: float}, rate: float|null, rateChange: float|null}>
     */
    public function yearComparison(): array
    {
        $years = MembershipFeeYear::query()->orderBy('year')->get();
        $entries = MembershipFeeEntry::query()
            ->whereIn('yearID', $years->pluck('yearID'))
            ->get(['entryID', 'yearID', 'amount', 'status'])
            ->groupBy('yearID');

        $rows = [];
        $previousRate = null;

        foreach ($years as $year) {
            $yearEntries = $entries->get($year->yearID, collect());
            $sum = fn (Collection $items) => ['count' => $items->count(), 'amount' => round($items->sum(fn (MembershipFeeEntry $entry) => $this->amount($entry, $year)), 2)];

            $total = $sum($yearEntries->where('status', '!=', 'exempt'));
            $paid = $sum($yearEntries->where('status', 'paid'));
            $rate = $total['amount'] > 0 ? round($paid['amount'] / $total['amount'] * 100, 1) : null;

            $rows[] = [
                'year' => $year,
                'total' => $total,
                'paid' => $paid,
                'open' => $sum($yearEntries->whereIn('status', ['open', MembershipFeeEntry::STATUS_PENDING])),
                'exempt' => $sum($yearEntries->where('status', 'exempt')),
                'rate' => $rate,
                'rateChange' => $rate !== null && $previousRate !== null ? round($rate - $previousRate, 1) : null,
            ];

            $previousRate = $rate ?? $previousRate;
        }

        return array_reverse($rows);
    }

    /**
     * Bezahlte Beiträge eines Jahres nach Zahlungsart.
     *
     * @return array<string, array{label: string, count: int, amount: float}>
     */
    public function paymentMethods(MembershipFeeYear $year): array
    {
        $paid = MembershipFeeEntry::query()->where('yearID', $year->yearID)->where('status', 'paid')->get();

        return collect(self::METHOD_LABELS)
            ->map(function (string $label, string $method) use ($paid, $year) {
                $items = $paid->filter(fn (MembershipFeeEntry $entry) => ($entry->payment_method ?: 'manual') === $method
                    || ($method === 'manual' && ! array_key_exists((string) $entry->payment_method, self::METHOD_LABELS)));

                return ['label' => $label, 'count' => $items->count(), 'amount' => round($items->sum(fn (MembershipFeeEntry $entry) => $this->amount($entry, $year)), 2)];
            })
            ->all();
    }

    /**
     * Wie viele Beiträge ohne bzw. nach der 1., 2., … Erinnerung bezahlt
     * wurden – maßgeblich ist die letzte Erinnerung vor dem Zahlungsdatum –
     * und wie viele trotz Erinnerung noch offen sind.
     *
     * @return array{paidAfter: array<int, int>, openAfter: array<int, int>, maxLevel: int}
     */
    public function reminderEffect(MembershipFeeYear $year): array
    {
        $entries = MembershipFeeEntry::query()
            ->where('yearID', $year->yearID)
            ->whereIn('status', ['paid', 'open', MembershipFeeEntry::STATUS_PENDING])
            ->with(['prescriptions' => fn ($query) => $query->where('type', 'reminder')->whereNotNull('sent_at')])
            ->get();

        $maxLevel = max(1, (int) $year->max_reminders, (int) $entries->flatMap->prescriptions->max('reminder_level'));
        $paidAfter = array_fill(0, $maxLevel + 1, 0);
        $openAfter = array_fill(1, $maxLevel, 0);

        foreach ($entries as $entry) {
            if ($entry->status === 'paid') {
                $level = (int) $entry->prescriptions
                    ->filter(fn (MembershipFeePrescription $reminder) => $entry->paid_at === null || $reminder->sent_at->lte($entry->paid_at))
                    ->max('reminder_level');

                $paidAfter[min($level, $maxLevel)]++;

                continue;
            }

            $level = (int) $entry->prescriptions->max('reminder_level');

            if ($level > 0) {
                $openAfter[min($level, $maxLevel)]++;
            }
        }

        return ['paidAfter' => $paidAfter, 'openAfter' => $openAfter, 'maxLevel' => $maxLevel];
    }

    private function amount(MembershipFeeEntry $entry, MembershipFeeYear $year): float
    {
        return (float) ($entry->amount ?? $year->default_amount);
    }
}
