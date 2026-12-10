<?php

namespace App\Services;

use App\Models\Member;
use App\Models\MemberMembershipPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Mitgliederentwicklung je Kalenderjahr aus den Mitgliedschaftsperioden:
 * Bestand zum Jahresende sowie Ein- und Austritte im Jahr. Der Bestand des
 * laufenden Jahres ist die Zahl der aktiven Mitglieder, damit er mit der
 * Mitgliederliste und der Mitglieder-Kachel übereinstimmt. Wird in PHP
 * gerechnet, damit es auf jeder Datenbank gleich funktioniert — die Zahl
 * der Perioden ist überschaubar.
 */
class MemberHistory
{
    /**
     * @return list<array{year: int, stock: int, joined: int, left: int}>
     */
    public function years(int $count): array
    {
        $periods = MemberMembershipPeriod::query()
            ->whereNotNull('date_from')
            ->get(['memberID', 'date_from', 'date_to']);

        $currentYear = (int) now()->year;
        $activeMemberIds = Member::query()->active()->pluck('memberID')->flip();

        /*
         * Offene Perioden inaktiver Mitglieder sind Altdaten ohne
         * Austrittsdatum — sie würden sonst in jedem späteren Jahr mitgezählt.
         */
        $stockPeriods = $periods->reject(
            fn (MemberMembershipPeriod $period) => $period->date_to === null && ! $activeMemberIds->has($period->memberID)
        );

        return collect(range($currentYear - $count + 1, $currentYear))
            ->map(fn (int $year): array => [
                'year' => $year,
                'stock' => $year === $currentYear
                    ? $activeMemberIds->count()
                    : $this->stockAt($stockPeriods, CarbonImmutable::create($year, 12, 31)),
                'joined' => $periods->filter(fn (MemberMembershipPeriod $period) => $period->date_from->year === $year)->count(),
                'left' => $periods->filter(fn (MemberMembershipPeriod $period) => $period->date_to?->year === $year)->count(),
            ])
            ->all();
    }

    /**
     * Ein Mitglied mit mehreren Perioden zählt je Stichtag nur einmal.
     *
     * @param  Collection<int, MemberMembershipPeriod>  $periods
     */
    private function stockAt(Collection $periods, CarbonImmutable $cutoff): int
    {
        return $periods
            ->filter(fn (MemberMembershipPeriod $period) => $period->date_from->lte($cutoff)
                && ($period->date_to === null || $period->date_to->gt($cutoff)))
            ->unique('memberID')
            ->count();
    }
}
