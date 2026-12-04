<?php

namespace App\Services;

use App\Models\DutyPlanAbsence;
use App\Models\DutyPlanAssignment;
use App\Models\DutyPlanVolunteer;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Dienste je Helfer eines Dienstplans im gewählten Zeitraum – für die
 * Helfer-Übersicht.
 */
class DutyPlanStatistics
{
    /**
     * Ab so vielen Diensten Abstand zum Durchschnitt gilt ein Helfer als
     * auffällig viel bzw. wenig eingeteilt.
     */
    public const DEVIATION_THRESHOLD = 2;

    /**
     * @return Collection<int, array{
     *     key: string,
     *     name: string,
     *     external: bool,
     *     memberID: ?int,
     *     total: int,
     *     done: int,
     *     upcoming: int,
     *     deviation: ?string,
     *     absences: list<string>
     * }>
     */
    public function forPlan(int $planID, string $dateFrom, string $dateTo): Collection
    {
        $volunteers = DutyPlanVolunteer::query()
            ->with(['member', 'externalContact'])
            ->where('planID', $planID)
            ->where('active', true)
            ->get()
            ->filter(fn (DutyPlanVolunteer $volunteer) => $volunteer->is_external
                ? (bool) $volunteer->externalContact?->active
                : (bool) $volunteer->member?->active);

        $today = today()->toDateString();

        $assignments = DutyPlanAssignment::query()
            ->with('event')
            ->whereHas('event', fn ($query) => $query
                ->where('planID', $planID)
                ->whereBetween('duty_date', [$dateFrom, $dateTo]))
            ->get()
            ->groupBy(fn (DutyPlanAssignment $assignment) => $assignment->memberID
                ? 'member:'.$assignment->memberID
                : 'external:'.$assignment->externalContactID);

        $absences = DutyPlanAbsence::query()
            ->whereIn('memberID', $volunteers->pluck('memberID')->filter()->all() ?: [0])
            ->whereDate('date_from', '<=', $dateTo)
            ->whereDate('date_to', '>=', $dateFrom)
            ->orderBy('date_from')
            ->get()
            ->groupBy('memberID');

        $rows = $volunteers->map(function (DutyPlanVolunteer $volunteer) use ($assignments, $absences, $today) {
            $key = $volunteer->volunteer_key;
            $own = $assignments->get($key, collect());
            $done = $own->filter(fn (DutyPlanAssignment $assignment) => $assignment->event->duty_date->toDateString() < $today)->count();

            return [
                'key' => $key,
                'name' => $volunteer->is_external
                    ? (string) $volunteer->externalContact?->full_name
                    : (string) $volunteer->member?->full_name,
                'external' => $volunteer->is_external,
                'memberID' => $volunteer->memberID ? (int) $volunteer->memberID : null,
                'total' => $own->count(),
                'done' => $done,
                'upcoming' => $own->count() - $done,
                'deviation' => null,
                'absences' => $volunteer->memberID
                    ? $absences->get($volunteer->memberID, collect())
                        ->map(fn (DutyPlanAbsence $absence) => $this->formatRange($absence->date_from, $absence->date_to))
                        ->values()
                        ->all()
                    : [],
            ];
        });

        $average = $rows->isEmpty() ? 0 : $rows->avg('total');

        return $rows
            ->map(function (array $row) use ($average) {
                $row['deviation'] = match (true) {
                    $row['total'] - $average >= self::DEVIATION_THRESHOLD => 'high',
                    $average - $row['total'] >= self::DEVIATION_THRESHOLD => 'low',
                    default => null,
                };

                return $row;
            })
            ->sortBy([['total', 'desc'], ['name', 'asc']])
            ->values();
    }

    /**
     * @param  Collection<int, array{total: int}>  $rows
     * @return array{average: float, min: int, max: int}
     */
    public function summary(Collection $rows): array
    {
        return [
            'average' => round((float) ($rows->avg('total') ?? 0), 1),
            'min' => (int) ($rows->min('total') ?? 0),
            'max' => (int) ($rows->max('total') ?? 0),
        ];
    }

    private function formatRange(mixed $from, mixed $to): string
    {
        $from = Carbon::parse($from);
        $to = Carbon::parse($to);

        return $from->isSameDay($to)
            ? $from->format('d.m.Y')
            : $from->format('d.m.').' – '.$to->format('d.m.Y');
    }
}
