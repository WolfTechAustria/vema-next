<?php

namespace App\Livewire\MembershipFees;

use App\Models\MembershipFeeYear;
use App\Services\MembershipFeeReports;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Reiter „Auswertung“ der Mitgliedsbeiträge.
 */
class Reports extends Component
{
    public ?int $yearId = null;

    public function mount(?int $yearId = null): void
    {
        abort_unless(auth()->guard('web')->user()?->canManageMembershipFees(), 403);

        $this->yearId = $yearId;
    }

    public function render(MembershipFeeReports $reports): View
    {
        $year = $this->yearId ? MembershipFeeYear::find($this->yearId) : null;

        return view('livewire.membership-fees.reports', [
            'year' => $year,
            'comparison' => $reports->yearComparison(),
            'methods' => $year ? $reports->paymentMethods($year) : [],
            'reminders' => $year ? $reports->reminderEffect($year) : null,
        ]);
    }
}
