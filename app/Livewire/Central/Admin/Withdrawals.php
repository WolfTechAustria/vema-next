<?php

namespace App\Livewire\Central\Admin;

use App\Models\ContractWithdrawal;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Online eingegangene Widerrufe; offene zuerst.
 */
class Withdrawals extends Component
{
    use WithPagination;

    public function toggleProcessed(int $withdrawalId): void
    {
        $withdrawal = ContractWithdrawal::query()->findOrFail($withdrawalId);

        $withdrawal->update(['processed_at' => $withdrawal->processed_at === null ? now() : null]);
    }

    public function render(): View
    {
        return view('livewire.central.admin.withdrawals', [
            'withdrawals' => ContractWithdrawal::query()
                ->with('tenant')
                ->orderByRaw('processed_at is not null')
                ->orderByDesc('received_at')
                ->paginate(25),
        ])->layout('layouts.platform-admin', [
            'title' => 'Widerrufe | Plattform-Admin',
        ]);
    }
}
