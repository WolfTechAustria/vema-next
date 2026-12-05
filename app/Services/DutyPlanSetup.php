<?php

namespace App\Services;

use App\Models\DutyPlan;
use App\Models\DutyPlanAssignment;
use App\Models\DutyPlanEvent;
use App\Models\DutyPlanVolunteer;

/**
 * Anlegen eines Dienstplans, Übernahme von Dienstbezeichnungen und
 * Helferliste sowie der Einrichtungsstand für die Statusleiste.
 */
class DutyPlanSetup
{
    /**
     * Legt einen Plan an und übernimmt auf Wunsch Dienstbezeichnungen und
     * Helferliste eines bestehenden Plans.
     */
    public function create(
        string $name,
        string $dateFrom,
        string $dateTo,
        bool $excludeHolidays,
        ?DutyPlan $source = null
    ): DutyPlan {
        $plan = DutyPlan::create([
            'name' => $name,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'exclude_holidays' => $excludeHolidays,
        ]);

        $description = 'Dienstplan '.$plan->activityName().' wurde angelegt.';

        if ($source) {
            $copied = $this->copyRolesAndVolunteers($source, $plan);

            $description .= ' Von '.$source->activityName().' übernommen: '
                .$copied['roles'].' Dienstbezeichnungen, '
                .$copied['volunteers'].' Helfer.';
        }

        ActivityLogger::log(
            'duty.plan_created',
            $description,
            'DutyPlan',
            $plan->planID,
            ActivityLogger::created($plan->fresh()->activitySnapshot(), DutyPlan::ACTIVITY_LABELS)
        );

        return $plan;
    }

    /**
     * Kopiert Dienstbezeichnungen und Helferliste (Mitglieder + externe
     * Helfer) eines bestehenden Plans in einen neuen/anderen Plan. Termine
     * und bereits erfolgte Einteilungen werden bewusst NICHT übernommen.
     *
     * @return array{roles: int, volunteers: int} Anzahl der übernommenen Einträge
     */
    public function copyRolesAndVolunteers(DutyPlan $source, DutyPlan $target): array
    {
        $roles = 0;

        foreach ($source->roles as $role) {
            $target->roles()->create(
                collect($role->toArray())
                    ->except(['roleID', 'planID', 'created_at', 'updated_at'])
                    ->all()
            );

            $roles++;
        }

        return ['roles' => $roles, 'volunteers' => $this->copyVolunteers($source, $target)];
    }

    /**
     * Übernimmt die Helferliste; bereits vorhandene Helfer bleiben unverändert.
     *
     * @return int Anzahl neu übernommener Helfer
     */
    public function copyVolunteers(DutyPlan $source, DutyPlan $target): int
    {
        $added = 0;

        foreach (DutyPlanVolunteer::where('planID', $source->planID)->get() as $volunteer) {
            $copy = DutyPlanVolunteer::firstOrCreate(
                [
                    'planID' => $target->planID,
                    'memberID' => $volunteer->memberID,
                    'externalContactID' => $volunteer->externalContactID,
                ],
                [
                    'active' => $volunteer->active,
                    'weekday_mask' => $volunteer->weekday_mask,
                ]
            );

            if ($copy->wasRecentlyCreated) {
                $added++;
            }
        }

        return $added;
    }

    /**
     * Aktive Helfer eines Plans (nur aktive Mitglieder bzw. Kontakte).
     */
    public function activeVolunteerCount(int $planID): int
    {
        return DutyPlanVolunteer::query()
            ->where('planID', $planID)
            ->where('active', true)
            ->where(fn ($query) => $query
                ->whereHas('member', fn ($q) => $q->where('active', true))
                ->orWhereHas('externalContact', fn ($q) => $q->where('active', true)))
            ->count();
    }

    /**
     * Einrichtungsstand für die Statusleiste: Zeitraum, Dienstbezeichnungen,
     * Helfer, Termine und Einteilung.
     *
     * @return list<array{key: string, label: string, detail: string, done: bool}>
     */
    public function status(DutyPlan $plan, string $dateFrom, string $dateTo): array
    {
        $roles = $plan->roles()->where('active', true)->count();
        $volunteers = $this->activeVolunteerCount($plan->planID);

        $events = DutyPlanEvent::query()
            ->where('planID', $plan->planID)
            ->whereBetween('duty_date', [$dateFrom, $dateTo])
            ->withCount('assignments')
            ->get(['eventID', 'required_helpers']);

        $requiredSlots = (int) $events->sum('required_helpers');
        $filledSlots = (int) $events->sum(fn (DutyPlanEvent $event) => min($event->assignments_count, $event->required_helpers));
        $completeEvents = $events->filter(fn (DutyPlanEvent $event) => $event->assignments_count >= $event->required_helpers)->count();
        $openSlots = $requiredSlots - $filledSlots;

        return [
            [
                'key' => 'period',
                'label' => 'Zeitraum',
                'detail' => $plan->date_from->format('d.m.').' – '.$plan->date_to->format('d.m.Y'),
                'done' => true,
            ],
            [
                'key' => 'roles',
                'label' => 'Dienstbezeichnungen',
                'detail' => $roles === 0 ? 'noch keine' : $roles.' aktiv',
                'done' => $roles > 0,
            ],
            [
                'key' => 'volunteers',
                'label' => 'Helfer',
                'detail' => $volunteers === 0 ? 'noch keine' : $volunteers.' aktiv',
                'done' => $volunteers > 0,
            ],
            [
                'key' => 'events',
                'label' => 'Termine',
                'detail' => $events->isEmpty() ? 'noch nicht erzeugt' : $events->count().' erzeugt',
                'done' => $events->isNotEmpty(),
            ],
            [
                'key' => 'assignments',
                'label' => 'Einteilung',
                'detail' => $events->isEmpty()
                    ? 'noch nicht möglich'
                    : $completeEvents.' von '.$events->count().' vollständig'.($openSlots > 0 ? ' · '.$openSlots.' Plätze offen' : ''),
                'done' => $events->isNotEmpty() && $openSlots === 0,
            ],
        ];
    }

    /**
     * Gibt es im Zeitraum bereits Einteilungen?
     */
    public function hasAssignments(int $planID, string $dateFrom, string $dateTo): bool
    {
        return DutyPlanAssignment::query()
            ->whereHas('event', fn ($query) => $query
                ->where('planID', $planID)
                ->whereBetween('duty_date', [$dateFrom, $dateTo]))
            ->exists();
    }
}
