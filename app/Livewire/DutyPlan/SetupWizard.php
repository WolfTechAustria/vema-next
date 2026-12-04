<?php

namespace App\Livewire\DutyPlan;

use App\Models\DutyPlan;
use App\Models\DutyPlanRole;
use App\Services\ActivityLogger;
use App\Services\DutyPlanAssignmentService;
use App\Services\DutyPlanGeneratorService;
use App\Services\DutyPlanSetup;
use Carbon\CarbonPeriod;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Assistent für einen neuen Dienstplan: Grunddaten → Dienstbezeichnungen →
 * Helfer → Termine erzeugen → automatisch einteilen.
 */
class SetupWizard extends Component
{
    public const STEPS = [
        1 => 'Grunddaten',
        2 => 'Dienstbezeichnungen',
        3 => 'Helfer',
        4 => 'Termine',
        5 => 'Einteilung',
    ];

    public int $step = 1;

    public ?int $planId = null;

    public string $name = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public bool $excludeHolidays = true;

    public ?int $sourcePlanId = null;

    /**
     * Ergebnis des letzten Schritts (Termine erzeugt / eingeteilt).
     */
    public ?string $stepResult = null;

    public function mount(): void
    {
        /*
         * Vorschlag: an den zuletzt endenden Plan anschließen und dessen
         * Dienstbezeichnungen und Helfer übernehmen – frühestens ab morgen.
         */
        $latest = DutyPlan::query()->orderByDesc('date_to')->orderByDesc('planID')->first();

        $this->sourcePlanId = $latest?->planID;

        $start = $latest
            ? $latest->date_to->copy()->addDay()
            : now()->startOfYear();

        if ($start->lt(today())) {
            $start = today()->addDay();
        }

        $this->dateFrom = $start->toDateString();
        $this->dateTo = $start->copy()->addYear()->subDay()->toDateString();
    }

    #[On('duty-plan-roles-updated')]
    public function refreshRoles(): void
    {
        // Neu rendern genügt, damit die Zahl der Dienstbezeichnungen stimmt.
    }

    public function createPlan(DutyPlanSetup $setup): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'dateFrom' => ['required', 'date'],
            'dateTo' => ['required', 'date', 'after_or_equal:dateFrom'],
            'excludeHolidays' => ['boolean'],
            'sourcePlanId' => ['nullable', 'integer'],
        ], [
            'name.required' => 'Bitte gib dem Dienstplan einen Namen.',
            'dateTo.after_or_equal' => 'Das Ende muss nach dem Beginn liegen.',
        ]);

        $plan = $setup->create(
            $validated['name'],
            $validated['dateFrom'],
            $validated['dateTo'],
            $validated['excludeHolidays'],
            $this->sourcePlanId ? DutyPlan::find($this->sourcePlanId) : null
        );

        $this->planId = $plan->planID;
        $this->step = 2;
    }

    public function next(): void
    {
        if ($this->planId && $this->step < 5) {
            $this->step++;
            $this->stepResult = null;
        }
    }

    public function back(): void
    {
        if ($this->step > 2) {
            $this->step--;
            $this->stepResult = null;
        }
    }

    public function copyVolunteers(DutyPlanSetup $setup): void
    {
        $plan = $this->plan();
        $source = $this->sourcePlanId ? DutyPlan::find($this->sourcePlanId) : null;

        if (! $plan || ! $source || $source->planID === $plan->planID) {
            return;
        }

        $added = $setup->copyVolunteers($source, $plan);

        ActivityLogger::log(
            'duty.volunteers_copied',
            'Helferliste von Dienstplan '.$source->activityName().' in Dienstplan '.$plan->activityName()
                .' übernommen: '.$added.' neu.',
            'DutyPlan',
            $plan->planID
        );

        $this->stepResult = $added.' Helfer übernommen.';
    }

    public function generateEvents(DutyPlanGeneratorService $generator): void
    {
        $plan = $this->plan();

        if (! $plan || $plan->roles()->where('active', true)->doesntExist()) {
            $this->addError('step', 'Lege zuerst mindestens eine Dienstbezeichnung an.');

            return;
        }

        $result = $generator->generate($plan, $plan->date_from->toDateString(), $plan->date_to->toDateString());

        ActivityLogger::log(
            'duty.events_generated',
            'Termine für Dienstplan '.$plan->activityName().' ('.$plan->date_from->format('d.m.Y').' – '
                .$plan->date_to->format('d.m.Y').') erzeugt: '
                .$result['created'].' neu, '.$result['updated'].' aktualisiert, '
                .$result['removed'].' entfernt, '.$result['skipped_holidays'].' Feiertagstermine ausgelassen.',
            'DutyPlan',
            $plan->planID
        );

        $this->step = 5;
        $this->stepResult = $result['created'].' Termine erzeugt.';
    }

    public function assign(DutyPlanAssignmentService $service, DutyPlanSetup $setup): void
    {
        $plan = $this->plan();

        if (! $plan) {
            return;
        }

        if ($setup->activeVolunteerCount($plan->planID) === 0) {
            $this->addError('step', 'Diesem Dienstplan sind noch keine Helfer zugeordnet.');

            return;
        }

        $result = $service->assign($plan->planID, $plan->date_from->toDateString(), $plan->date_to->toDateString());

        ActivityLogger::log(
            'duty.auto_assigned',
            'Automatische Einteilung im Dienstplan '.$plan->activityName().' für '
                .$plan->date_from->format('d.m.Y').' – '.$plan->date_to->format('d.m.Y').': '
                .$result['assigned'].' Helfer eingeteilt, '.$result['unfilled'].' Plätze nicht besetzt.',
            'DutyPlan',
            $plan->planID
        );

        session()->flash(
            'success',
            'Der Dienstplan ist fertig: '.$result['assigned'].' Helfer eingeteilt.'
                .($result['unfilled'] > 0 ? ' '.$result['unfilled'].' Plätze konnten nicht besetzt werden.' : '')
        );

        $this->finish();
    }

    /**
     * Schließt den Assistenten und zeigt den Plan in der Einteilung.
     */
    public function finish(): void
    {
        $this->dispatch('duty-plan-ready', planId: $this->planId);
    }

    public function cancel(): void
    {
        $this->dispatch('duty-plan-ready', planId: $this->planId);
    }

    private function plan(): ?DutyPlan
    {
        return $this->planId ? DutyPlan::find($this->planId) : null;
    }

    /**
     * Ungefähre Zahl der Termine, die „Termine erzeugen“ anlegen würde.
     */
    private function estimatedEvents(DutyPlan $plan): int
    {
        $roles = DutyPlanRole::query()->where('planID', $plan->planID)->where('active', true)->get();
        $generator = app(DutyPlanGeneratorService::class);
        $count = 0;

        foreach (CarbonPeriod::create($plan->date_from, $plan->date_to) as $date) {
            if ($plan->exclude_holidays && $generator->isAustrianHoliday($date)) {
                continue;
            }

            $count += $roles->filter(fn (DutyPlanRole $role) => $role->isActiveOnWeekday($date->isoWeekday()))->count();
        }

        return $count;
    }

    public function render(DutyPlanSetup $setup): View
    {
        $plan = $this->plan();

        return view('livewire.duty-plan.setup-wizard', [
            'plan' => $plan,
            'plans' => DutyPlan::query()->orderByDesc('date_from')->get(),
            'source' => $this->sourcePlanId ? DutyPlan::find($this->sourcePlanId) : null,
            'roleCount' => $plan ? $plan->roles()->where('active', true)->count() : 0,
            'volunteerCount' => $plan ? $setup->activeVolunteerCount($plan->planID) : 0,
            'estimatedEvents' => $plan && $this->step === 4 ? $this->estimatedEvents($plan) : 0,
        ]);
    }
}
