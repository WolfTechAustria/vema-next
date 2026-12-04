<?php

namespace App\Services;

use App\Enums\DutySwapStatus;
use App\Mail\DutyPlanChangedMail;
use App\Models\DutyPlan;
use App\Models\DutyPlanAbsence;
use App\Models\DutyPlanAssignment;
use App\Models\DutyPlanEvent;
use App\Models\DutyPlanVolunteer;
use App\Models\DutySwapRequest;
use App\Models\ExternalContact;
use App\Models\Member;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class DutyPlanAssignmentService
{
    /**
     * Höchstzahl an Verschiebungen beim Ausgleich, als Schutz vor Endlosschleifen.
     */
    private const MAX_BALANCE_MOVES = 500;

    /**
     * Teilt den Zeitraum komplett neu ein (bestehende Einteilungen werden ersetzt).
     *
     * @return array{assigned: int, unfilled: int, group_violations: list<array{date: string, duty_name: string, group: ?string}>}
     */
    public function assign(
        int $planID,
        string $dateFrom,
        string $dateTo
    ): array {
        $events = $this->loadEvents($planID, $dateFrom, $dateTo)
            ->groupBy(fn (DutyPlanEvent $event) => $event->duty_date->toDateString());

        $volunteers = $this->loadVolunteers($planID);

        $assigned = 0;
        $unfilled = 0;
        $groupViolations = [];

        DB::transaction(function () use (
            $planID,
            $events,
            $volunteers,
            $dateFrom,
            $dateTo,
            &$assigned,
            &$unfilled,
            &$groupViolations
        ) {
            /*
             * Bestehende Zuweisungen im gewählten Zeitraum löschen.
             */
            DutyPlanAssignment::query()
                ->whereHas(
                    'event',
                    fn ($q) => $q->where('planID', $planID)
                        ->whereBetween(
                            'duty_date',
                            [$dateFrom, $dateTo]
                        )
                )
                ->delete();

            $serviceCounts = [];
            $serviceDates = [];
            $teamCounts = [];

            foreach ($volunteers as $candidate) {
                $serviceCounts[$candidate['key']] = 0;
                $serviceDates[$candidate['key']] = [];
            }

            /*
             * Frühere Dienste berücksichtigen.
             */
            $previousAssignments = DutyPlanAssignment::query()
                ->with('event')
                ->whereHas(
                    'event',
                    fn ($q) => $q->where('planID', $planID)
                        ->where('duty_date', '<', $dateFrom)
                )
                ->get();

            foreach ($previousAssignments as $assignment) {
                $key = $this->assignmentKey($assignment);

                if ($key && array_key_exists($key, $serviceDates)) {
                    $serviceDates[$key][] = $assignment->event->duty_date->toDateString();
                }
            }

            /*
             * Termine durchlaufen, gruppiert nach Datum: eine Person darf
             * nicht gleichzeitig zwei Rollen desselben Tages besetzen
             * (z. B. nicht Bar UND Auswertung am selben Tag).
             */
            foreach ($events as $eventsOfDate) {
                $selectedOnDate = [];

                foreach ($this->sortByRestriction($eventsOfDate) as $event) {
                    $role = $event->role;
                    $groupQuota = $this->groupQuota($event);
                    $groupFilled = 0;

                    for (
                        $slot = 0;
                        $slot < $event->required_helpers;
                        $slot++
                    ) {
                        $remainingSlots = $event->required_helpers - $slot;

                        $candidate = $this->pickForSlot(
                            $event,
                            $volunteers,
                            $selectedOnDate,
                            $serviceCounts,
                            $serviceDates,
                            $teamCounts,
                            $groupQuota > 0 && ($groupQuota - $groupFilled) >= $remainingSlots,
                            $groupViolations
                        );

                        if (! $candidate) {
                            $unfilled++;

                            continue;
                        }

                        DutyPlanAssignment::create([
                            'eventID' => $event->eventID,
                            'memberID' => $candidate['memberID'],
                            'externalContactID' => $candidate['externalContactID'],
                            'slot_no' => $slot + 1,
                        ]);

                        $key = $candidate['key'];

                        /*
                         * Teamstatistik aktualisieren.
                         */
                        foreach ($selectedOnDate as $otherKey) {
                            $teamKey = $this->teamKey($key, $otherKey);
                            $teamCounts[$teamKey] = ($teamCounts[$teamKey] ?? 0) + 1;
                        }

                        $selectedOnDate[] = $key;

                        if (
                            $groupQuota > 0
                            && in_array($role->requiredGroupID, $candidate['groupIDs'], true)
                        ) {
                            $groupFilled++;
                        }

                        $serviceCounts[$key]++;
                        $serviceDates[$key][] = $event->duty_date->toDateString();

                        $assigned++;
                    }
                }
            }
        });

        return [
            'assigned' => $assigned,
            'unfilled' => $unfilled,
            'group_violations' => $groupViolations,
        ];
    }

    /**
     * Passt einen bereits eingeteilten Zeitraum ab einem Stichtag minimal an:
     * Dienste vor dem Stichtag bleiben unverändert. Ab dem Stichtag werden
     * ungültige Einteilungen (Helfer inaktiv, abwesend, Wochentag nicht
     * verfügbar, Fähigkeit fehlt) ersetzt, freie Plätze besetzt und danach nur
     * so viele Dienste verschoben, bis die Verteilung wieder fair ist
     * (höchstens ein Dienst Unterschied). Dienste mit offener Tauschanfrage
     * werden nur angefasst, wenn sie ungültig sind.
     *
     * @return array{
     *     assigned: int,
     *     unfilled: int,
     *     group_violations: list<array{date: string, duty_name: string, group: ?string}>,
     *     changes: list<array{eventID: int, date: string, duty_name: string, removed: ?string, added: ?string, reason: string}>,
     *     names: array<string, string>
     * }
     */
    public function reassignFrom(
        int $planID,
        string $dateFrom,
        string $dateTo,
        string $fixedUntil
    ): array {
        $editableFrom = max($dateFrom, $fixedUntil);

        $volunteers = $this->loadVolunteers($planID)->keyBy('key');

        $editableEvents = $this->loadEvents($planID, $editableFrom, $dateTo)
            ->load('assignments');

        $assigned = 0;
        $unfilled = 0;
        $groupViolations = [];
        $changes = [];
        $names = [];

        DB::transaction(function () use (
            $planID,
            $dateFrom,
            $dateTo,
            $volunteers,
            $editableEvents,
            &$assigned,
            &$unfilled,
            &$groupViolations,
            &$changes,
            &$names
        ) {
            $serviceCounts = array_fill_keys($volunteers->keys()->all(), 0);
            $serviceDates = array_fill_keys($volunteers->keys()->all(), []);

            /*
             * Alle Dienste des Plans für die Abstände, die Dienste im
             * Zeitraum zusätzlich für die Fairness.
             */
            $planAssignments = DutyPlanAssignment::query()
                ->with('event')
                ->whereHas('event', fn ($q) => $q->where('planID', $planID))
                ->get();

            foreach ($planAssignments as $assignment) {
                $key = $this->assignmentKey($assignment);

                if (! $key || ! array_key_exists($key, $serviceDates)) {
                    continue;
                }

                $date = $assignment->event->duty_date->toDateString();
                $serviceDates[$key][] = $date;

                if ($date >= $dateFrom && $date <= $dateTo) {
                    $serviceCounts[$key]++;
                }
            }

            $assignmentIDs = $editableEvents->flatMap->assignments->pluck('assignmentID')->all();

            $protectedIDs = DutySwapRequest::query()
                ->open()
                ->where(fn ($query) => $query
                    ->whereIn('assignmentID', $assignmentIDs ?: [0])
                    ->orWhereIn('targetAssignmentID', $assignmentIDs ?: [0]))
                ->get(['assignmentID', 'targetAssignmentID'])
                ->flatMap(fn (DutySwapRequest $swap) => [$swap->assignmentID, $swap->targetAssignmentID])
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->all();

            $recordChange = function (DutyPlanEvent $event, ?string $removed, ?string $added, string $reason) use (&$changes) {
                $changes[] = [
                    'eventID' => $event->eventID,
                    'date' => $event->duty_date->toDateString(),
                    'duty_name' => $event->duty_name,
                    'removed' => $removed,
                    'added' => $added,
                    'reason' => $reason,
                ];
            };

            $forgetService = function (string $key, string $date) use (&$serviceCounts, &$serviceDates, $dateFrom, $dateTo) {
                if (! array_key_exists($key, $serviceDates)) {
                    return;
                }

                $index = array_search($date, $serviceDates[$key], true);

                if ($index !== false) {
                    unset($serviceDates[$key][$index]);
                }

                if ($date >= $dateFrom && $date <= $dateTo) {
                    $serviceCounts[$key]--;
                }
            };

            $rememberService = function (string $key, string $date) use (&$serviceCounts, &$serviceDates) {
                $serviceDates[$key][] = $date;
                $serviceCounts[$key]++;
            };

            /*
             * Phase A: ungültige Einteilungen ab dem Stichtag entfernen.
             */
            $keysOnDate = [];

            foreach ($editableEvents as $event) {
                $date = $event->duty_date->toDateString();
                $keysOnDate[$date] ??= [];

                foreach ($event->assignments as $assignment) {
                    $key = $this->assignmentKey($assignment);
                    $names[$key ?? ''] ??= $this->assignmentName($assignment);

                    $isValid = $key
                        && $volunteers->has($key)
                        && ! in_array($key, $keysOnDate[$date], true)
                        && $this->isEligible($volunteers[$key], $event);

                    if ($isValid) {
                        $keysOnDate[$date][] = $key;

                        continue;
                    }

                    $this->dropOpenSwaps($assignment);
                    $assignment->delete();

                    if ($key) {
                        $forgetService($key, $date);
                    }

                    $recordChange($event, $key, null, 'invalid');
                }

                $event->unsetRelation('assignments');
                $event->load('assignments');
            }

            /*
             * Phase B: freie Plätze ab dem Stichtag besetzen.
             */
            foreach ($editableEvents->groupBy(fn (DutyPlanEvent $event) => $event->duty_date->toDateString()) as $date => $eventsOfDate) {
                foreach ($this->sortByRestriction($eventsOfDate) as $event) {
                    $missing = $event->required_helpers - $event->assignments->count();

                    if ($missing <= 0) {
                        continue;
                    }

                    $groupQuota = $this->groupQuota($event);
                    $groupFilled = $this->groupMembersOnEvent($event, $volunteers);
                    $freeSlots = array_values(array_diff(
                        range(1, $event->required_helpers),
                        $event->assignments->pluck('slot_no')->all()
                    ));

                    for ($index = 0; $index < $missing; $index++) {
                        $teamCounts = [];

                        $candidate = $this->pickForSlot(
                            $event,
                            $volunteers->values(),
                            $keysOnDate[$date],
                            $serviceCounts,
                            $serviceDates,
                            $teamCounts,
                            $groupQuota > 0 && ($groupQuota - $groupFilled) >= ($missing - $index),
                            $groupViolations
                        );

                        if (! $candidate) {
                            $unfilled++;

                            continue;
                        }

                        DutyPlanAssignment::create([
                            'eventID' => $event->eventID,
                            'memberID' => $candidate['memberID'],
                            'externalContactID' => $candidate['externalContactID'],
                            'slot_no' => $freeSlots[$index] ?? ($event->assignments->max('slot_no') + $index + 1),
                        ]);

                        $key = $candidate['key'];
                        $keysOnDate[$date][] = $key;
                        $rememberService($key, $date);

                        if ($groupQuota > 0 && in_array($event->role->requiredGroupID, $candidate['groupIDs'], true)) {
                            $groupFilled++;
                        }

                        $recordChange($event, null, $key, 'gap');
                        $assigned++;
                    }

                    $event->load('assignments');
                }
            }

            /*
             * Phase C: Verteilung ausgleichen – immer nur ein Dienst vom
             * Helfer mit den meisten zum Helfer mit den wenigsten Diensten,
             * solange der Unterschied mindestens zwei Dienste beträgt.
             */
            for ($move = 0; $move < self::MAX_BALANCE_MOVES; $move++) {
                $moved = false;
                $byLoad = collect($serviceCounts)->sortDesc();
                $byLeast = collect($serviceCounts)->sort();

                foreach ($byLoad as $overloadedKey => $overloadedCount) {
                    foreach ($byLeast as $underloadedKey => $underloadedCount) {
                        if ($overloadedCount - $underloadedCount < 2) {
                            break;
                        }

                        $assignment = $this->findBalancingMove(
                            $editableEvents,
                            $volunteers,
                            (string) $overloadedKey,
                            (string) $underloadedKey,
                            $keysOnDate,
                            $serviceDates,
                            $protectedIDs
                        );

                        if (! $assignment) {
                            continue;
                        }

                        $event = $editableEvents->firstWhere('eventID', $assignment->eventID);
                        $date = $event->duty_date->toDateString();
                        $candidate = $volunteers[$underloadedKey];

                        $assignment->delete();

                        DutyPlanAssignment::create([
                            'eventID' => $event->eventID,
                            'memberID' => $candidate['memberID'],
                            'externalContactID' => $candidate['externalContactID'],
                            'slot_no' => $assignment->slot_no,
                        ]);

                        $forgetService((string) $overloadedKey, $date);
                        $rememberService((string) $underloadedKey, $date);
                        $keysOnDate[$date] = array_values(array_diff($keysOnDate[$date], [(string) $overloadedKey]));
                        $keysOnDate[$date][] = (string) $underloadedKey;

                        $event->load('assignments');
                        $recordChange($event, (string) $overloadedKey, (string) $underloadedKey, 'balance');
                        $moved = true;

                        break 2;
                    }
                }

                if (! $moved) {
                    break;
                }
            }
        });

        foreach ($volunteers as $key => $candidate) {
            $names[$key] = $this->volunteerName($candidate);
        }

        unset($names['']);

        return [
            'assigned' => $assigned,
            'unfilled' => $unfilled,
            'group_violations' => $groupViolations,
            'changes' => $changes,
            'names' => $names,
        ];
    }

    /**
     * Schickt jedem Helfer, dessen Dienste sich netto geändert haben, genau
     * eine Mail mit neuen und weggefallenen Diensten.
     *
     * @param  list<array{eventID: int, removed: ?string, added: ?string}>  $changes
     * @return int Anzahl verschickter Mails
     */
    public function notifyAffectedHelpers(DutyPlan $plan, array $changes): int
    {
        $perHelper = [];

        foreach ($changes as $change) {
            if ($change['added']) {
                $perHelper[$change['added']]['added'][] = $change['eventID'];
            }

            if ($change['removed']) {
                $perHelper[$change['removed']]['removed'][] = $change['eventID'];
            }
        }

        $events = DutyPlanEvent::query()
            ->whereIn('eventID', collect($changes)->pluck('eventID')->unique()->all() ?: [0])
            ->get()
            ->keyBy('eventID');

        $swaps = app(DutySwaps::class);
        $sent = 0;

        foreach ($perHelper as $key => $eventIDs) {
            $added = array_diff($eventIDs['added'] ?? [], $eventIDs['removed'] ?? []);
            $removed = array_diff($eventIDs['removed'] ?? [], $eventIDs['added'] ?? []);

            if ($added === [] && $removed === []) {
                continue;
            }

            $recipient = $this->recipientFor($key);

            if (! $recipient) {
                continue;
            }

            $describe = fn (array $ids) => collect($ids)
                ->map(fn (int $id) => $events[$id] ?? null)
                ->filter()
                ->sortBy(fn (DutyPlanEvent $event) => $event->duty_date->toDateString().' '.$event->start_time)
                ->map(fn (DutyPlanEvent $event) => $swaps->describe($event))
                ->values()
                ->all();

            $mail = new DutyPlanChangedMail(
                $recipient['name'],
                (string) $plan->name,
                $describe($added),
                $describe($removed),
                $recipient['portal'] ? route('member.duties') : null
            );

            try {
                Mail::to($recipient['email'])->send($mail);
                $sent++;
            } catch (Throwable $exception) {
                Log::warning('Info-Mail zur Dienstplan-Änderung konnte nicht versendet werden.', [
                    'helper' => $key,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return $sent;
    }

    /**
     * @return array{name: string, email: string, portal: bool}|null
     */
    protected function recipientFor(string $key): ?array
    {
        $parsed = DutyPlanVolunteer::parseVolunteerKey($key);

        if (($parsed['type'] ?? null) === 'member') {
            $member = Member::query()->with('emails')->find($parsed['id']);
            $email = $member?->emails->first()?->email;

            return $email ? ['name' => (string) $member->name, 'email' => $email, 'portal' => true] : null;
        }

        if (($parsed['type'] ?? null) === 'external') {
            $contact = ExternalContact::query()->find($parsed['id']);

            return $contact?->email ? ['name' => (string) $contact->name, 'email' => $contact->email, 'portal' => false] : null;
        }

        return null;
    }

    /**
     * Sucht einen Dienst des überlasteten Helfers ab dem Stichtag, den der
     * unterlastete Helfer gültig übernehmen kann. Bevorzugt Termine, bei
     * denen der neue Helfer möglichst weit von seinen anderen Diensten weg ist.
     *
     * @param  array<string, list<string>>  $keysOnDate
     * @param  array<string, list<string>>  $serviceDates
     * @param  list<int>  $protectedIDs
     */
    protected function findBalancingMove(
        Collection $editableEvents,
        Collection $volunteers,
        string $overloadedKey,
        string $underloadedKey,
        array $keysOnDate,
        array $serviceDates,
        array $protectedIDs
    ): ?DutyPlanAssignment {
        $candidate = $volunteers[$underloadedKey];
        $best = null;
        $bestDistance = -1;

        foreach ($editableEvents as $event) {
            $date = $event->duty_date->toDateString();

            if (in_array($underloadedKey, $keysOnDate[$date] ?? [], true)) {
                continue;
            }

            $assignment = $event->assignments->first(
                fn (DutyPlanAssignment $assignment) => $this->assignmentKey($assignment) === $overloadedKey
                    && ! in_array((int) $assignment->assignmentID, $protectedIDs, true)
            );

            if (! $assignment || ! $this->isEligible($candidate, $event)) {
                continue;
            }

            /*
             * Pflichtgruppe darf durch die Verschiebung nicht unterschritten werden.
             */
            $groupQuota = $this->groupQuota($event);
            $groupID = $event->role?->requiredGroupID;

            if (
                $groupQuota > 0
                && in_array($groupID, $volunteers[$overloadedKey]['groupIDs'], true)
                && ! in_array($groupID, $candidate['groupIDs'], true)
                && $this->groupMembersOnEvent($event, $volunteers) <= $groupQuota
            ) {
                continue;
            }

            $distance = min($this->nearestServiceDistance($serviceDates[$underloadedKey] ?? [], $event->duty_date) ?? 9999, 365);

            if ($distance > $bestDistance) {
                $best = $assignment;
                $bestDistance = $distance;
            }
        }

        return $best;
    }

    /**
     * Offene Tauschanfragen zu einer wegfallenden Einteilung sind hinfällig.
     */
    protected function dropOpenSwaps(DutyPlanAssignment $assignment): void
    {
        DutySwapRequest::query()
            ->open()
            ->where(fn ($query) => $query
                ->where('assignmentID', $assignment->assignmentID)
                ->orWhere('targetAssignmentID', $assignment->assignmentID))
            ->get()
            ->each(function (DutySwapRequest $swap) {
                $swap->update(['status' => DutySwapStatus::Obsolete]);

                ActivityLogger::log(
                    'duty.swap_obsolete',
                    'Tauschanfrage #'.$swap->swapID.' ist durch die Anpassung des Dienstplans hinfällig.',
                    'DutySwapRequest',
                    $swap->swapID
                );
            });
    }

    /**
     * Besetzt einen Platz; ist der Platz für die Pflichtgruppe reserviert und
     * niemand aus der Gruppe verfügbar, wird aus dem freien Pool besetzt und
     * ein Verstoß gemeldet.
     *
     * @param  list<string>  $selectedOnDate
     * @param  array<string, int>  $serviceCounts
     * @param  array<string, list<string>>  $serviceDates
     * @param  array<string, int>  $teamCounts
     * @param  list<array{date: string, duty_name: string, group: ?string}>  $groupViolations
     */
    protected function pickForSlot(
        DutyPlanEvent $event,
        Collection $volunteers,
        array $selectedOnDate,
        array $serviceCounts,
        array $serviceDates,
        array $teamCounts,
        bool $mustBeGroupMember,
        array &$groupViolations
    ): ?array {
        $role = $event->role;

        $candidate = $this->pickCandidate(
            $event,
            $volunteers,
            $selectedOnDate,
            $serviceCounts,
            $serviceDates,
            $teamCounts,
            $mustBeGroupMember ? $role->requiredGroupID : null
        );

        if (! $candidate && $mustBeGroupMember) {
            // Niemand aus der Pflichtgruppe verfügbar — Slot trotzdem aus dem
            // regulären Pool besetzen, aber als Verstoß melden (nie leer lassen).
            $candidate = $this->pickCandidate(
                $event,
                $volunteers,
                $selectedOnDate,
                $serviceCounts,
                $serviceDates,
                $teamCounts,
                null
            );

            if ($candidate) {
                $groupViolations[] = [
                    'date' => $event->duty_date->toDateString(),
                    'duty_name' => $event->duty_name,
                    'group' => $role->requiredGroup?->name,
                ];
            }
        }

        return $candidate;
    }

    /**
     * @param  list<string>  $selected
     * @param  array<string, int>  $serviceCounts
     * @param  array<string, list<string>>  $serviceDates
     * @param  array<string, int>  $teamCounts
     */
    protected function pickCandidate(
        DutyPlanEvent $event,
        Collection $volunteers,
        array $selected,
        array $serviceCounts,
        array $serviceDates,
        array $teamCounts,
        ?int $requireGroupID = null
    ): ?array {
        $eligible = $volunteers->filter(
            fn (array $candidate) => ! in_array($candidate['key'], $selected, true)
                && $this->isEligible($candidate, $event, $requireGroupID)
        );

        if ($eligible->isEmpty()) {
            return null;
        }

        return $eligible
            ->map(function (array $candidate) use (
                $event,
                $selected,
                $serviceCounts,
                $serviceDates,
                $teamCounts
            ) {
                $key = $candidate['key'];

                $serviceCount = $serviceCounts[$key] ?? 0;

                $distance = $this->nearestServiceDistance($serviceDates[$key] ?? [], $event->duty_date);

                /*
                 * Wiederholte Teams vermeiden.
                 */
                $teamPenalty = 0;

                foreach ($selected as $otherKey) {
                    $teamPenalty += $teamCounts[$this->teamKey($key, $otherKey)] ?? 0;
                }

                /*
                 * Zu kurze Abstände stark bestrafen.
                 */
                $consecutivePenalty = ($distance !== null && $distance <= 4) ? 1000 : 0;

                $score =
                    ($serviceCount * 100)
                    - min($distance ?? 9999, 365)
                    + ($teamPenalty * 25)
                    + $consecutivePenalty
                    + random_int(0, 20);

                return [
                    'candidate' => $candidate,
                    'score' => $score,
                ];
            })
            ->sortBy('score')
            ->first()['candidate']
            ?? null;
    }

    /**
     * Darf der Helfer diesen Termin übernehmen (Verfügbarkeit, Abwesenheit,
     * Pflicht-Fähigkeit, ggf. Pflichtgruppe)?
     */
    protected function isEligible(array $candidate, DutyPlanEvent $event, ?int $requireGroupID = null): bool
    {
        if (! $candidate['volunteer']->isAvailableOnWeekday($event->duty_date->isoWeekday())) {
            return false;
        }

        if ($this->isAbsent($candidate, $event->duty_date)) {
            return false;
        }

        $requiredSkillID = $event->role?->requiredSkillID;

        if ($requiredSkillID && ! in_array((int) $requiredSkillID, $candidate['skillIDs'], true)) {
            return false;
        }

        return ! $requireGroupID || in_array($requireGroupID, $candidate['groupIDs'], true);
    }

    /**
     * Abstand in Tagen zum nächstgelegenen Dienst (davor oder danach).
     *
     * @param  list<string>  $dates
     */
    protected function nearestServiceDistance(array $dates, CarbonInterface $date): ?int
    {
        $nearest = null;

        foreach ($dates as $serviceDate) {
            $distance = (int) abs(Carbon::parse($serviceDate)->startOfDay()->diffInDays($date->copy()->startOfDay()));

            if ($nearest === null || $distance < $nearest) {
                $nearest = $distance;
            }
        }

        return $nearest;
    }

    /**
     * Rollen mit Pflicht-Fähigkeit zuerst (dafür gibt es KEINEN
     * Ausweich-Kandidaten), danach Rollen mit Pflichtgruppe (die im Notfall
     * auf den freien Pool ausweichen können), zuletzt unbeschränkte Rollen.
     * Sonst könnte z. B. "Bar" den einzigen passenden Kandidaten für
     * "Auswertung" desselben Tages vorweg verbrauchen.
     */
    protected function sortByRestriction(Collection $eventsOfDate): Collection
    {
        return $eventsOfDate->sortByDesc(
            fn (DutyPlanEvent $event) => ((int) ($event->role?->requiredSkillID !== null) * 2)
                + (int) ($event->role?->requiredGroupID !== null)
        );
    }

    protected function groupQuota(DutyPlanEvent $event): int
    {
        $role = $event->role;

        return ($role && $role->requiredGroupID)
            ? min(max(1, $role->required_group_min), $event->required_helpers)
            : 0;
    }

    protected function groupMembersOnEvent(DutyPlanEvent $event, Collection $volunteers): int
    {
        $groupID = $event->role?->requiredGroupID;

        if (! $groupID) {
            return 0;
        }

        return $event->assignments
            ->filter(function (DutyPlanAssignment $assignment) use ($volunteers, $groupID) {
                $key = $this->assignmentKey($assignment);

                return $key && $volunteers->has($key) && in_array($groupID, $volunteers[$key]['groupIDs'], true);
            })
            ->count();
    }

    /**
     * @return Collection<int, DutyPlanEvent>
     */
    protected function loadEvents(int $planID, string $dateFrom, string $dateTo): Collection
    {
        return DutyPlanEvent::query()
            ->where('tb_dutyplan_events.planID', $planID)
            ->whereBetween('tb_dutyplan_events.duty_date', [$dateFrom, $dateTo])
            ->with('role')
            ->join('tb_dutyplan_roles', 'tb_dutyplan_roles.roleID', '=', 'tb_dutyplan_events.roleID')
            ->orderBy('tb_dutyplan_events.duty_date')
            ->orderBy('tb_dutyplan_roles.sort_order')
            ->select('tb_dutyplan_events.*')
            ->get();
    }

    /**
     * Plan-eigene Helferliste (Mitglieder + externe Helfer) mit Fähigkeiten
     * und Gruppen.
     *
     * @return Collection<int, array{key: string, type: string, memberID: ?int, externalContactID: ?int, volunteer: DutyPlanVolunteer, skillIDs: list<int>, groupIDs: list<int>}>
     */
    protected function loadVolunteers(int $planID): Collection
    {
        $planVolunteers = DutyPlanVolunteer::query()
            ->with(['member', 'externalContact'])
            ->where('planID', $planID)
            ->where('active', true)
            ->where(function ($query) {
                $query
                    ->whereHas('member', fn ($q) => $q->where('active', true))
                    ->orWhereHas('externalContact', fn ($q) => $q->where('active', true));
            })
            ->get();

        $memberIDs = $planVolunteers->pluck('memberID')->filter()->all();
        $externalContactIDs = $planVolunteers->pluck('externalContactID')->filter()->all();

        $skillsByMember = $this->idsByOwner('tb_skill_members', 'memberID', 'skillID', $memberIDs);
        $skillsByExternal = $this->idsByOwner('tb_skill_external_contacts', 'externalContactID', 'skillID', $externalContactIDs);
        $groupsByMember = $this->idsByOwner('tb_recipient_group_members', 'memberID', 'groupID', $memberIDs);
        $groupsByExternal = $this->idsByOwner('tb_recipient_group_external_contacts', 'externalContactID', 'groupID', $externalContactIDs);

        return $planVolunteers->map(function (DutyPlanVolunteer $volunteer) use ($skillsByMember, $skillsByExternal, $groupsByMember, $groupsByExternal) {
            if ($volunteer->is_external) {
                return [
                    'key' => $volunteer->volunteer_key,
                    'type' => 'external',
                    'memberID' => null,
                    'externalContactID' => (int) $volunteer->externalContactID,
                    'volunteer' => $volunteer,
                    'skillIDs' => $skillsByExternal[$volunteer->externalContactID] ?? [],
                    'groupIDs' => $groupsByExternal[$volunteer->externalContactID] ?? [],
                ];
            }

            return [
                'key' => $volunteer->volunteer_key,
                'type' => 'member',
                'memberID' => (int) $volunteer->memberID,
                'externalContactID' => null,
                'volunteer' => $volunteer,
                'skillIDs' => $skillsByMember[$volunteer->memberID] ?? [],
                'groupIDs' => $groupsByMember[$volunteer->memberID] ?? [],
            ];
        })->values();
    }

    /**
     * @param  list<int>  $ownerIDs
     * @return Collection<int, list<int>>
     */
    protected function idsByOwner(string $table, string $ownerColumn, string $valueColumn, array $ownerIDs): Collection
    {
        return DB::table($table)
            ->whereIn($ownerColumn, $ownerIDs ?: [0])
            ->get()
            ->groupBy($ownerColumn)
            ->map(fn ($rows) => $rows->pluck($valueColumn)->map('intval')->all());
    }

    protected function isAbsent(
        array $candidate,
        CarbonInterface $date
    ): bool {
        /*
         * Bestehende Abwesenheitstabelle gilt momentan
         * ausschließlich für Mitglieder.
         */
        if ($candidate['type'] !== 'member') {
            return false;
        }

        return DutyPlanAbsence::query()
            ->where('memberID', $candidate['memberID'])
            ->whereDate('date_from', '<=', $date->toDateString())
            ->whereDate('date_to', '>=', $date->toDateString())
            ->exists();
    }

    protected function assignmentKey(
        DutyPlanAssignment $assignment
    ): ?string {
        if ($assignment->memberID) {
            return 'member:'.$assignment->memberID;
        }

        if ($assignment->externalContactID) {
            return 'external:'
                .$assignment->externalContactID;
        }

        return null;
    }

    protected function assignmentName(DutyPlanAssignment $assignment): string
    {
        return $assignment->member?->full_name
            ?? $assignment->externalContact?->full_name
            ?? 'Unbekannt';
    }

    protected function volunteerName(array $candidate): string
    {
        $volunteer = $candidate['volunteer'];

        return ($candidate['type'] === 'external'
            ? $volunteer->externalContact?->full_name
            : $volunteer->member?->full_name) ?? 'Unbekannt';
    }

    protected function teamKey(
        string $a,
        string $b
    ): string {
        $keys = [$a, $b];

        sort($keys);

        return implode('|', $keys);
    }
}
