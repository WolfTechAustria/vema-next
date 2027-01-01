<?php

namespace App\Livewire\Central\Admin;

use App\Models\PlatformProblem;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Fehlerseiten, fehlgeschlagene Aufgaben und E-Mail-Probleme aller Vereine;
 * offene zuerst.
 */
class Problems extends Component
{
    use WithPagination;

    public function toggleResolved(int $problemId): void
    {
        $problem = PlatformProblem::query()->findOrFail($problemId);

        $problem->update(['resolved_at' => $problem->resolved_at === null ? now() : null]);
    }

    public function render(): View
    {
        return view('livewire.central.admin.problems', [
            'problems' => PlatformProblem::query()
                ->with('tenant')
                ->orderByRaw('resolved_at is not null')
                ->orderByDesc('last_seen_at')
                ->paginate(25),
        ])->layout('layouts.platform-admin', [
            'title' => 'Probleme | Plattform-Admin',
        ]);
    }
}
