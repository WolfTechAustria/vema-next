<?php

namespace App\Livewire\DutyPlan;

use App\Enums\PushCategory;
use App\Exports\DutyPlanExport;
use App\Models\DutyPlan;
use App\Models\DutyPlanAbsence;
use App\Models\DutyPlanAssignment;
use App\Models\DutyPlanEvent;
use App\Models\DutyPlanRole;
use App\Models\DutyPlanVolunteer;
use App\Models\ExternalContact;
use App\Models\Member;
use App\Services\ActivityLogger;
use App\Services\DutyPlanAssignmentService;
use App\Services\DutyPlanGeneratorService;
use App\Services\DutyPlanSetup;
use App\Services\DutySwaps;
use App\Services\PdfLetterheadService;
use App\Services\PushNotifier;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class Index extends Component
{
    public ?int $deletePlanId = null;

    #[Url(as: 'plan')]
    public ?int $planId = null;

    public string $planName = '';

    public bool $showCreatePlan = false;

    public bool $copyFromCurrentPlan = true;

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $exportWeekday = 'all';

    public string $exportRole = 'all';

    public bool $excludeHolidays = true;

    public string $pdfNote = '';

    /**
     * Auswahl „ab Datum anpassen“ / „komplett neu“, wenn der Zeitraum schon
     * eingeteilt ist.
     */
    public bool $showAssignChoice = false;

    public string $reassignFrom = '';

    /**
     * Änderungen der letzten Anpassung zur Anzeige.
     *
     * @var list<array{date: string, duty_name: string, removed: ?string, added: ?string}>
     */
    public array $reassignChanges = [];

    /**
     * einteilung | helfer | einstellungen
     */
    #[Url]
    public string $tab = 'einteilung';

    /**
     * liste | kalender
     */
    #[Url(as: 'ansicht')]
    public string $display = 'liste';

    /**
     * Angezeigter Monat der Einteilung (Y-m).
     */
    #[Url]
    public string $month = '';

    public bool $onlyOpen = false;

    public string $filterRole = 'all';

    public string $filterHelper = '';

    /**
     * Termin, dessen Helferplätze in der Liste gerade bearbeitet werden.
     */
    public ?int $editingEventId = null;

    /**
     * Tag, der im Kalender gerade bearbeitet wird (Y-m-d).
     */
    public ?string $editingDate = null;

    public bool $showWizard = false;

    #[On('duty-plan-ready')]
    public function planReady(?int $planId = null): void
    {
        $this->showWizard = false;

        if ($planId && DutyPlan::query()->whereKey($planId)->exists()) {
            $this->selectPlan($planId);
            $this->tab = 'einteilung';
        }
    }

    public function openWizard(): void
    {
        $this->showWizard = true;
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['einteilung', 'helfer', 'einstellungen'], true) ? $tab : 'einteilung';
    }

    public function setDisplay(string $display): void
    {
        $this->display = $display === 'kalender' ? 'kalender' : 'liste';
        $this->editingEventId = null;
        $this->editingDate = null;
    }

    public function shiftMonth(int $offset): void
    {
        $this->month = $this->monthStart()->addMonthsNoOverflow($offset)->format('Y-m');
        $this->editingEventId = null;
        $this->editingDate = null;
    }

    public function editEvent(?int $eventId): void
    {
        $this->editingEventId = $this->editingEventId === $eventId ? null : $eventId;
    }

    public function editDate(?string $date): void
    {
        $this->editingDate = $this->editingDate === $date ? null : $date;
    }

    /**
     * Erster Tag des angezeigten Monats; ohne Auswahl der aktuelle Monat,
     * begrenzt auf den Zeitraum des Plans.
     */
    public function monthStart(): Carbon
    {
        if (preg_match('/^\d{4}-\d{2}$/', $this->month)) {
            return Carbon::createFromFormat('Y-m-d', $this->month.'-01')->startOfDay();
        }

        $today = Carbon::parse(today()->toDateString());

        if ($this->dateFrom && $today->lt(Carbon::parse($this->dateFrom))) {
            return Carbon::parse($this->dateFrom)->startOfMonth();
        }

        if ($this->dateTo && $today->gt(Carbon::parse($this->dateTo))) {
            return Carbon::parse($this->dateTo)->startOfMonth();
        }

        return $today->copy()->startOfMonth();
    }

    public function canShiftMonth(int $offset): bool
    {
        if (! $this->dateFrom || ! $this->dateTo) {
            return false;
        }

        $target = $this->monthStart()->addMonthsNoOverflow($offset);

        return $offset < 0
            ? $target->endOfMonth()->gte(Carbon::parse($this->dateFrom))
            : $target->lte(Carbon::parse($this->dateTo));
    }

    /**
     * @return list<array{key: string, label: string, detail: string, done: bool}>
     */
    public function getSetupStatusProperty(): array
    {
        $plan = $this->planId ? DutyPlan::find($this->planId) : null;

        return $plan && $this->dateFrom && $this->dateTo
            ? app(DutyPlanSetup::class)->status($plan, $this->dateFrom, $this->dateTo)
            : [];
    }

    #[On('duty-plan-roles-updated')]
    public function refreshAfterRolesUpdated(): void
    {
        // Kein eigener Zustand zu aktualisieren — das Neu-Rendern selbst
        // genügt, damit die Terminliste die aktuellen Rollen-Daten aus der
        // (bereits im RolesEditor-Kindkomponente gespeicherten) DB liest.
    }

    public function mount(): void
    {
        $plan = ($this->planId ? DutyPlan::find($this->planId) : null)
            ?? DutyPlan::query()
                ->orderByDesc('date_from')
                ->first();

        if ($plan) {
            $month = $this->month;
            $this->selectPlan($plan->planID);
            $this->month = $month;

            return;
        }

        $this->dateFrom = now()
            ->startOfYear()
            ->format('Y-m-d');

        $this->dateTo = now()
            ->endOfYear()
            ->format('Y-m-d');
    }

    public function selectPlan(int $planId): void
    {
        $plan = DutyPlan::findOrFail($planId);

        $this->planId = $plan->planID;

        $this->planName = $plan->name;

        $this->dateFrom = $plan->date_from->format('Y-m-d');
        $this->dateTo = $plan->date_to->format('Y-m-d');

        $this->excludeHolidays =
            (bool) $plan->exclude_holidays;

        $this->pdfNote = $plan->pdf_note ?? '';

        $this->month = '';
        $this->editingEventId = null;
        $this->editingDate = null;
        $this->filterHelper = '';
        $this->filterRole = 'all';

        $this->resetValidation();
    }

    public function createPlan(): void
    {
        $validated = $this->validate([
            'planName' => [
                'required',
                'string',
                'max:150',
            ],

            'dateFrom' => [
                'required',
                'date',
            ],

            'dateTo' => [
                'required',
                'date',
                'after_or_equal:dateFrom',
            ],

            'excludeHolidays' => [
                'boolean',
            ],
        ]);

        $sourcePlanId = $this->copyFromCurrentPlan ? $this->planId : null;

        $plan = app(DutyPlanSetup::class)->create(
            $validated['planName'],
            $validated['dateFrom'],
            $validated['dateTo'],
            $validated['excludeHolidays'],
            $sourcePlanId ? DutyPlan::find($sourcePlanId) : null
        );

        $this->selectPlan($plan->planID);

        $this->showCreatePlan = false;

        session()->flash(
            'success',
            'Dienstplan wurde angelegt.'
            .($sourcePlanId ? ' Dienstbezeichnungen und Helferliste wurden vom vorherigen Plan übernommen.' : '')
        );
    }

    public function savePlan(): void
    {
        if (! $this->planId) {
            return;
        }

        $validated = $this->validate([
            'planName' => [
                'required',
                'string',
                'max:150',
            ],

            'dateFrom' => [
                'required',
                'date',
            ],

            'dateTo' => [
                'required',
                'date',
                'after_or_equal:dateFrom',
            ],

            'excludeHolidays' => [
                'boolean',
            ],

            'pdfNote' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $plan = DutyPlan::findOrFail($this->planId);
        $before = $plan->activitySnapshot();

        $plan->update([
            'name' => $validated['planName'],
            'date_from' => $validated['dateFrom'],
            'date_to' => $validated['dateTo'],
            'exclude_holidays' => $validated['excludeHolidays'],
            'pdf_note' => $validated['pdfNote'] ?: null,
        ]);

        $changes = ActivityLogger::changes($before, $plan->fresh()->activitySnapshot(), DutyPlan::ACTIVITY_LABELS);

        if ($changes !== []) {
            ActivityLogger::log(
                'duty.plan_updated',
                'Dienstplan '.$plan->activityName().' wurde geändert.',
                'DutyPlan',
                $plan->planID,
                $changes
            );
        }

        session()->flash(
            'success',
            'Dienstplan wurde gespeichert.'
        );
    }

    public function duplicatePlan(): void
    {
        if (! $this->planId) {
            return;
        }

        $source = DutyPlan::findOrFail($this->planId);

        $copy = DutyPlan::create([
            'name' => $source->name.' Kopie',
            'date_from' => $source->date_from,
            'date_to' => $source->date_to,
            'exclude_holidays' => $source->exclude_holidays,
            'pdf_note' => $source->pdf_note,
        ]);

        $copied = app(DutyPlanSetup::class)->copyRolesAndVolunteers($source, $copy);

        ActivityLogger::log(
            'duty.plan_duplicated',
            'Dienstplan '.$source->activityName().' wurde als '.$copy->activityName().' dupliziert ('
                .$copied['roles'].' Dienstbezeichnungen, '.$copied['volunteers'].' Helfer übernommen).',
            'DutyPlan',
            $copy->planID
        );

        $this->selectPlan($copy->planID);

        session()->flash(
            'success',
            'Dienstplan wurde dupliziert. Dienstbezeichnungen und Helferliste wurden übernommen, Termine und Einteilungen nicht.'
        );
    }

    public function deletePlan(): void
    {
        if (! $this->planId) {
            return;
        }

        $plan = DutyPlan::findOrFail($this->planId);

        $plan->delete();

        ActivityLogger::log(
            'duty.plan_deleted',
            'Dienstplan '.$plan->activityName().' ('.$plan->date_from->format('d.m.Y').' – '
                .$plan->date_to->format('d.m.Y').') wurde gelöscht.',
            'DutyPlan',
            $plan->planID
        );

        $nextPlan = DutyPlan::query()
            ->orderByDesc('date_from')
            ->first();

        if ($nextPlan) {
            $this->selectPlan($nextPlan->planID);
        } else {
            $this->planId = null;
            $this->planName = '';

            $this->dateFrom = now()->startOfYear()->format('Y-m-d');
            $this->dateTo = now()->endOfYear()->format('Y-m-d');
        }

        session()->flash('success', 'Dienstplan wurde gelöscht.');
    }

    public function exportPdf()
    {
        $weekday = $this->exportWeekday === 'all'
            ? null
            : (int) $this->exportWeekday;

        $roleId = $this->exportRole === 'all'
            ? null
            : (int) $this->exportRole;

        $events = DutyPlanEvent::query()
            ->where('tb_dutyplan_events.planID', $this->planId)
            ->with([
                'role',
                'assignments.member',
                'assignments.externalContact',
            ])
            ->whereBetween('tb_dutyplan_events.duty_date', [
                $this->dateFrom,
                $this->dateTo,
            ])
            ->when(
                $weekday,
                fn ($query) => $query->whereRaw(
                    'WEEKDAY(tb_dutyplan_events.duty_date) + 1 = ?',
                    [$weekday]
                )
            )
            ->when(
                $roleId,
                fn ($query) => $query->where('tb_dutyplan_events.roleID', $roleId)
            )
            ->join('tb_dutyplan_roles', 'tb_dutyplan_roles.roleID', '=', 'tb_dutyplan_events.roleID')
            ->orderBy('tb_dutyplan_events.duty_date')
            ->orderBy('tb_dutyplan_roles.sort_order')
            ->select('tb_dutyplan_events.*')
            ->get();

        $weekdayName = $weekday
            ? $this->weekdayName($weekday)
            : 'Alle';

        $maxHelperColumns = min(8, max(1, $events->max('required_helpers') ?? 1));

        $filename = sprintf(
            'Dienstplan_%s_%s_%s.pdf',
            $weekdayName,
            $this->dateFrom,
            $this->dateTo
        );

        $plan = DutyPlan::find($this->planId);

        $pdf = Pdf::loadView('pdf.duty-plan', [
            'events' => $events,
            'title' => 'Arbeitseinteilung '.($plan?->name ?? ''),
            'note' => $plan?->pdf_note,
            'dateFrom' => $this->dateFrom,
            'dateTo' => $this->dateTo,
            'maxHelperColumns' => $maxHelperColumns,
        ])
            ->setPaper('a4', 'portrait');

        $finalPdf = app(PdfLetterheadService::class)->applyListBackground($pdf->output());

        return response()->streamDownload(
            fn () => print ($finalPdf),
            $filename
        );
    }

    public function exportExcel()
    {
        $weekday = $this->exportWeekday === 'all'
            ? null
            : (int) $this->exportWeekday;

        $roleId = $this->exportRole === 'all'
            ? null
            : (int) $this->exportRole;

        $weekdayName = $weekday
            ? $this->weekdayName($weekday)
            : 'Alle';

        $filename = sprintf(
            'Dienstplan_%s_%s_%s.xlsx',
            $weekdayName,
            $this->dateFrom,
            $this->dateTo
        );

        return Excel::download(
            new DutyPlanExport(
                $this->planId,
                $this->dateFrom,
                $this->dateTo,
                $weekday,
                $roleId
            ),
            $filename
        );
    }

    public function updateAssignment(
        int $eventId,
        int $slotNo,
        ?string $volunteerKey
    ): void {
        $assignment = DutyPlanAssignment::query()
            ->where('eventID', $eventId)
            ->where('slot_no', $slotNo)
            ->first();

        $previousHelper = $this->assignmentHelperName($assignment);
        $previousMemberID = $assignment?->memberID;

        if (! $volunteerKey) {
            if ($assignment) {
                $assignment->delete();

                $this->logAssignmentChange(DutyPlanEvent::find($eventId), $slotNo, $previousHelper, null);
            }

            return;
        }

        [$type, $id] = array_pad(
            explode(':', $volunteerKey, 2),
            2,
            null
        );

        $id = (int) $id;

        if (
            ! in_array($type, ['member', 'external'], true)
            || $id <= 0
        ) {
            return;
        }

        $event = DutyPlanEvent::with('role')->findOrFail($eventId);

        $alreadyAssignedThisEvent = DutyPlanAssignment::query()
            ->where('eventID', $eventId)
            ->where('slot_no', '!=', $slotNo)
            ->where(function ($query) use ($type, $id) {

                if ($type === 'member') {
                    $query->where('memberID', $id);
                } else {
                    $query->where('externalContactID', $id);
                }

            })
            ->exists();

        if ($alreadyAssignedThisEvent) {
            session()->flash(
                'error',
                'Dieser Helfer ist bei diesem Termin bereits eingeteilt.'
            );

            return;
        }

        /*
         * Auch keine Doppelbelegung über mehrere Rollen desselben Tages
         * (z. B. nicht Bar UND Auswertung am selben Tag).
         */
        $alreadyAssignedThisDate = DutyPlanAssignment::query()
            ->where('eventID', '!=', $eventId)
            ->whereHas('event', fn ($q) => $q
                ->where('planID', $event->planID)
                ->whereDate('duty_date', $event->duty_date))
            ->where(function ($query) use ($type, $id) {

                if ($type === 'member') {
                    $query->where('memberID', $id);
                } else {
                    $query->where('externalContactID', $id);
                }

            })
            ->exists();

        if ($alreadyAssignedThisDate) {
            session()->flash(
                'error',
                'Dieser Helfer ist an diesem Tag bereits einer anderen Dienstbezeichnung zugeteilt.'
            );

            return;
        }

        $requiredSkillID = $event->role?->requiredSkillID;

        if ($requiredSkillID) {
            $hasSkill = $type === 'member'
                ? Member::find($id)?->skills->contains('skillID', $requiredSkillID)
                : ExternalContact::find($id)?->skills->contains('skillID', $requiredSkillID);

            if (! $hasSkill) {
                session()->flash(
                    'error',
                    'Dieser Helfer hat nicht die für "'.$event->duty_name.'" erforderliche Fähigkeit.'
                );

                return;
            }
        }

        $assignment = DutyPlanAssignment::updateOrCreate(
            [
                'eventID' => $eventId,
                'slot_no' => $slotNo,
            ],
            [
                'memberID' => $type === 'member'
                        ? $id
                        : null,

                'externalContactID' => $type === 'external'
                        ? $id
                        : null,
            ]
        );

        $this->logAssignmentChange(
            $event,
            $slotNo,
            $previousHelper,
            $this->assignmentHelperName($assignment->fresh())
        );

        if ($type === 'member' && $id !== $previousMemberID && ! $event->duty_date->isPast()) {
            app(PushNotifier::class)->toMembers(
                Member::query()->whereKey($id)->get(),
                PushCategory::Duties,
                'Neuer Dienst',
                'Du bist eingeteilt: '.app(DutySwaps::class)->describe($event).'.',
                route('member.duties'),
                'duty-assignment-'.$assignment->assignmentID,
            );
        }
    }

    /**
     * Name des eingeteilten Helfers für das Aktivitätsprotokoll.
     */
    private function assignmentHelperName(?DutyPlanAssignment $assignment): ?string
    {
        if (! $assignment) {
            return null;
        }

        if ($assignment->externalContactID) {
            return $assignment->externalContact?->full_name.' (extern)';
        }

        return $assignment->member?->full_name;
    }

    /**
     * Protokolliert die Änderung eines einzelnen Helferplatzes
     * (kein Eintrag, wenn derselbe Helfer erneut gewählt wurde).
     */
    private function logAssignmentChange(
        ?DutyPlanEvent $event,
        int $slotNo,
        ?string $previousHelper,
        ?string $newHelper
    ): void {
        $changes = ActivityLogger::changes(
            ['slot' => $previousHelper],
            ['slot' => $newHelper],
            ['slot' => 'Helfer '.$slotNo]
        );

        if (! $event || $changes === []) {
            return;
        }

        ActivityLogger::log(
            'duty.assignment_changed',
            'Einteilung für „'.$event->duty_name.'“ am '.$event->duty_date->format('d.m.Y').' wurde geändert.',
            'DutyPlanEvent',
            $event->eventID,
            $changes
        );
    }

    protected function rules(): array
    {
        return [
            'dateFrom' => ['required', 'date'],
            'dateTo' => ['required', 'date', 'after_or_equal:dateFrom'],

            'excludeHolidays' => ['boolean'],
        ];
    }

    public function getEventsProperty()
    {
        if (! $this->planId) {
            return collect();
        }

        if (! $this->dateFrom || ! $this->dateTo) {
            return collect();
        }

        $monthStart = $this->monthStart();
        $from = max($this->dateFrom, $monthStart->toDateString());
        $to = min($this->dateTo, $monthStart->copy()->endOfMonth()->toDateString());

        $helper = DutyPlanVolunteer::parseVolunteerKey($this->filterHelper);

        return DutyPlanEvent::query()
            ->with([
                'role.requiredGroup',
                'role.requiredSkill',
                'assignments.member',
                'assignments.externalContact',
            ])
            ->where('tb_dutyplan_events.planID', $this->planId)
            ->whereBetween('tb_dutyplan_events.duty_date', [$from, $to])
            ->when($this->filterRole !== 'all', fn ($query) => $query->where('tb_dutyplan_events.roleID', (int) $this->filterRole))
            ->when($helper, fn ($query) => $query->whereHas('assignments', fn ($q) => $q->where(
                $helper['type'] === 'member' ? 'memberID' : 'externalContactID',
                $helper['id']
            )))
            ->join('tb_dutyplan_roles', 'tb_dutyplan_roles.roleID', '=', 'tb_dutyplan_events.roleID')
            ->orderBy('tb_dutyplan_events.duty_date')
            ->orderBy('tb_dutyplan_roles.sort_order')
            ->select('tb_dutyplan_events.*')
            ->withCount('assignments')
            ->get()
            ->when($this->onlyOpen, fn ($events) => $events
                ->filter(fn (DutyPlanEvent $event) => $event->assignments_count < $event->required_helpers)
                ->values());
    }

    /**
     * Monatsraster für die Kalenderansicht: Wochen mit je 7 Tagen (Mo–So),
     * Termine nach Datum gruppiert.
     *
     * @return list<list<array{date: Carbon, inMonth: bool, inPlan: bool, events: Collection}>>
     */
    public function calendarWeeks(): array
    {
        $monthStart = $this->monthStart();
        $eventsByDate = $this->events->groupBy(fn (DutyPlanEvent $event) => $event->duty_date->toDateString());

        $day = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $end = $monthStart->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $weeks = [];

        while ($day->lte($end)) {
            $week = [];

            for ($i = 0; $i < 7; $i++) {
                $date = $day->toDateString();

                $week[] = [
                    'date' => $day->copy(),
                    'inMonth' => $day->month === $monthStart->month,
                    'inPlan' => $date >= $this->dateFrom && $date <= $this->dateTo,
                    'events' => $eventsByDate->get($date, collect()),
                ];

                $day->addDay();
            }

            $weeks[] = $week;
        }

        return $weeks;
    }

    public function getExportableRolesProperty()
    {
        if (! $this->planId) {
            return collect();
        }

        return DutyPlanRole::where('planID', $this->planId)
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Meldet, ob einem Termin ein Pflichtgruppen-Mitglied fehlt (Rolle hat
     * eine Pflichtgruppe, aber keine der Zuteilungen ist Mitglied davon).
     */
    public function eventGroupWarning(DutyPlanEvent $event): ?string
    {
        $role = $event->role;

        if (! $role || ! $role->requiresGroup()) {
            return null;
        }

        $groupMemberIDs = $role->requiredGroup
            ?->members()
            ->pluck('memberID')
            ->all() ?? [];

        $matches = $event->assignments
            ->filter(fn ($assignment) => $assignment->memberID && in_array($assignment->memberID, $groupMemberIDs, true))
            ->count();

        if ($matches >= $role->required_group_min) {
            return null;
        }

        return 'Mindestens '
            .$role->required_group_min
            .' Helfer aus "'
            .$role->requiredGroup->name
            .'" fehlt.';
    }

    /**
     * Ist der Zeitraum schon eingeteilt, wird zuerst gefragt, ob nur ab einem
     * Tag angepasst oder komplett neu eingeteilt werden soll.
     */
    public function startAutoAssign(DutyPlanAssignmentService $service): void
    {
        $this->validate([
            'dateFrom' => ['required', 'date'],
            'dateTo' => ['required', 'date', 'after_or_equal:dateFrom'],
        ]);

        $hasAssignments = $this->planId && DutyPlanAssignment::query()
            ->whereHas('event', fn ($query) => $query
                ->where('planID', $this->planId)
                ->whereBetween('duty_date', [$this->dateFrom, $this->dateTo]))
            ->exists();

        if (! $hasAssignments) {
            $this->autoAssign($service);

            return;
        }

        $tomorrow = today()->addDay()->toDateString();
        $this->reassignFrom = min(max($tomorrow, $this->dateFrom), $this->dateTo);
        $this->showAssignChoice = true;
    }

    public function cancelAssignChoice(): void
    {
        $this->showAssignChoice = false;
        $this->resetErrorBag('reassignFrom');
    }

    /**
     * Passt die Einteilung ab einem Tag minimal an; frühere Dienste bleiben.
     */
    public function partialAutoAssign(DutyPlanAssignmentService $service): void
    {
        $this->validate([
            'dateFrom' => ['required', 'date'],
            'dateTo' => ['required', 'date', 'after_or_equal:dateFrom'],
            'reassignFrom' => ['required', 'date', 'after_or_equal:dateFrom', 'before_or_equal:dateTo'],
        ], [
            'reassignFrom.required' => 'Bitte wähle den Tag, ab dem angepasst werden soll.',
            'reassignFrom.after_or_equal' => 'Der Tag muss im gewählten Zeitraum liegen.',
            'reassignFrom.before_or_equal' => 'Der Tag muss im gewählten Zeitraum liegen.',
        ]);

        $plan = DutyPlan::find($this->planId);

        if (! $plan) {
            $this->addError('planId', 'Bitte zuerst einen Dienstplan auswählen.');

            return;
        }

        $result = $service->reassignFrom($plan->planID, $this->dateFrom, $this->dateTo, $this->reassignFrom);
        $notified = $service->notifyAffectedHelpers($plan, $result['changes']);

        $changes = collect($result['changes']);
        $replaced = $changes->where('reason', 'invalid')->count();
        $moved = $changes->where('reason', 'balance')->count();
        $changedDuties = $changes->pluck('eventID')->unique()->count();
        $fixedFrom = Carbon::parse($this->reassignFrom)->format('d.m.Y');

        ActivityLogger::log(
            'duty.partial_reassigned',
            'Dienstplan '.$plan->activityName().' ab '.$fixedFrom.' angepasst: '
                .$replaced.' Einteilungen entfernt, '
                .$result['assigned'].' Plätze neu besetzt, '
                .$moved.' Dienste zum Ausgleich verschoben, '
                .$result['unfilled'].' Plätze nicht besetzt, '
                .$notified.' Helfer informiert.',
            'DutyPlan',
            $plan->planID
        );

        $this->reassignChanges = $changes
            ->map(fn (array $change) => [
                'date' => $change['date'],
                'duty_name' => $change['duty_name'],
                'removed' => $change['removed'] ? ($result['names'][$change['removed']] ?? 'Unbekannt') : null,
                'added' => $change['added'] ? ($result['names'][$change['added']] ?? 'Unbekannt') : null,
            ])
            ->sortBy('date')
            ->values()
            ->all();

        $this->showAssignChoice = false;

        session()->flash(
            'success',
            $changedDuties === 0
                ? 'Ab '.$fixedFrom.' war keine Anpassung nötig – die Einteilung ist gültig und fair verteilt.'
                : $changedDuties.' Dienste ab '.$fixedFrom.' geändert, '.$notified.' Helfer per E-Mail informiert.'
                    .($result['unfilled'] > 0 ? ' '.$result['unfilled'].' Plätze konnten nicht besetzt werden.' : '')
        );

        $this->flashGroupViolations($result['group_violations']);
    }

    public function autoAssign(
        DutyPlanAssignmentService $service
    ): void {
        $this->showAssignChoice = false;
        $this->reassignChanges = [];

        $this->validate([
            'dateFrom' => ['required', 'date'],
            'dateTo' => ['required', 'date', 'after_or_equal:dateFrom'],
        ]);

        if (! $this->planId) {
            $this->addError(
                'planId',
                'Bitte zuerst einen Dienstplan auswählen.'
            );

            return;
        }

        $result = $service->assign(
            $this->planId,
            $this->dateFrom,
            $this->dateTo
        );

        ActivityLogger::log(
            'duty.auto_assigned',
            'Automatische Einteilung im Dienstplan '.DutyPlan::find($this->planId)?->activityName()
                .' für '.$this->formattedPeriod().': '
                .$result['assigned'].' Helfer eingeteilt, '
                .$result['unfilled'].' Plätze nicht besetzt.',
            'DutyPlan',
            $this->planId
        );

        session()->flash(
            'success',
            $result['assigned']
            .' Helfer wurden eingeteilt.'
            .(
                $result['unfilled'] > 0
                    ? ' '
                    .$result['unfilled']
                    .' Plätze konnten nicht besetzt werden.'
                    : ''
            )
        );

        $this->flashGroupViolations($result['group_violations']);
    }

    /**
     * @param  list<array{date: string, duty_name: string, group: ?string}>  $violations
     */
    private function flashGroupViolations(array $violations): void
    {
        if ($violations === []) {
            return;
        }

        $lines = collect($violations)
            ->map(fn ($v) => Carbon::parse($v['date'])->format('d.m.Y').' ('.$v['duty_name'].'): kein Helfer aus "'.$v['group'].'" verfügbar')
            ->implode('; ');

        session()->flash(
            'warning',
            'Pflichtgruppen-Anforderung nicht erfüllt bei: '.$lines
        );
    }

    public function weekdayName(int $weekday): string
    {
        return match ($weekday) {
            1 => 'Montag',
            2 => 'Dienstag',
            3 => 'Mittwoch',
            4 => 'Donnerstag',
            5 => 'Freitag',
            6 => 'Samstag',
            7 => 'Sonntag',
        };
    }

    public function generateEvents(
        DutyPlanGeneratorService $generator
    ): void {
        $this->validate();

        if (! $this->planId) {
            $this->addError(
                'planId',
                'Bitte zuerst einen Dienstplan auswählen oder erstellen.'
            );

            return;
        }

        $plan = DutyPlan::findOrFail($this->planId);

        $activeRoles = $plan->roles()->where('active', true)->count();

        if ($activeRoles === 0) {
            session()->flash(
                'error',
                'Für diesen Dienstplan sind noch keine (aktiven) Dienstbezeichnungen angelegt.'
            );

            return;
        }

        $result = $generator->generate(
            $plan,
            $this->dateFrom,
            $this->dateTo
        );

        ActivityLogger::log(
            'duty.events_generated',
            'Termine für Dienstplan '.$plan->activityName().' ('.$this->formattedPeriod().') erzeugt: '
                .$result['created'].' neu, '
                .$result['updated'].' aktualisiert, '
                .$result['removed'].' entfernt, '
                .$result['skipped_holidays'].' Feiertagstermine ausgelassen.',
            'DutyPlan',
            $plan->planID
        );

        $message = $result['created']
            .' Termine erzeugt, '
            .$result['updated']
            .' aktualisiert.';

        if ($result['skipped_holidays'] > 0) {
            $message .= ' '.$result['skipped_holidays'].' Feiertagstermine wurden ausgelassen.';
        }

        if ($result['removed'] > 0) {
            $message .= ' '.$result['removed'].' verwaiste Termine ohne Einteilung wurden entfernt.';
        }

        if ($result['orphaned'] > 0) {
            $message .= ' '.$result['orphaned'].' verwaiste Termine mit bestehenden Einteilungen wurden NICHT entfernt — bitte prüfen.';
        }

        session()->flash('success', $message);
    }

    /**
     * Gewählter Zeitraum für das Aktivitätsprotokoll, z. B. „01.01.2026 – 31.12.2026“.
     */
    private function formattedPeriod(): string
    {
        return Carbon::parse($this->dateFrom)->format('d.m.Y').' – '.Carbon::parse($this->dateTo)->format('d.m.Y');
    }

    public function holidayName($date): ?string
    {
        return app(DutyPlanGeneratorService::class)
            ->getHolidayName(
                Carbon::parse($date)
            );
    }

    public function memberAvailableForEvent(
        int $memberId,
        $date
    ): bool {
        return ! DutyPlanAbsence::query()
            ->where('memberID', $memberId)
            ->whereDate('date_from', '<=', $date)
            ->whereDate('date_to', '>=', $date)
            ->exists();
    }

    public function render()
    {

        $volunteers = DutyPlanVolunteer::query()
            ->with('member.skills')
            ->where('planID', $this->planId)
            ->whereNotNull('memberID')
            ->where('active', 1)
            ->get()
            ->filter(fn ($volunteer) => $volunteer->member !== null
                && (bool) $volunteer->member->active
            )
            ->sortBy(fn ($volunteer) => $volunteer->member->surname.' '.$volunteer->member->name
            )
            ->values();

        $externalVolunteers = DutyPlanVolunteer::query()
            ->with('externalContact.skills')
            ->where('planID', $this->planId)
            ->whereNotNull('externalContactID')
            ->where('active', true)
            ->whereHas(
                'externalContact',
                fn ($query) => $query->where('active', true)
            )
            ->get()
            ->sortBy(
                fn ($volunteer) => $volunteer->externalContact->surname
                    .' '
                    .$volunteer->externalContact->name
            )
            ->values();

        return view('livewire.duty-plan.index', [
            'volunteers' => $volunteers,
            'externalVolunteers' => $externalVolunteers,
        ])->layout('layouts.app', [
            'title' => 'Dienstplan | VEMA',
            'heading' => 'Dienstplan',
        ]);
    }
}
