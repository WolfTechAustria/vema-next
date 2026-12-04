<?php

namespace App\Livewire\DutyPlan;

use App\Services\DutyPlanStatistics;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * Helfer-Übersicht im Dienstplan: Dienste je Helfer, Abweichung vom
 * Durchschnitt und Abwesenheiten im Zeitraum.
 */
class HelperOverview extends Component
{
    #[Reactive]
    public ?int $planId = null;

    #[Reactive]
    public string $dateFrom = '';

    #[Reactive]
    public string $dateTo = '';

    public function render(DutyPlanStatistics $statistics): View
    {
        $rows = $this->planId && $this->dateFrom && $this->dateTo
            ? $statistics->forPlan($this->planId, $this->dateFrom, $this->dateTo)
            : collect();

        return view('livewire.duty-plan.helper-overview', [
            'rows' => $rows,
            'summary' => $statistics->summary($rows),
        ]);
    }
}
