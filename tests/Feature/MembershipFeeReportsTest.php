<?php

use App\Livewire\MembershipFees\Index as MembershipFeesIndex;
use App\Livewire\MembershipFees\Reports;
use App\Models\Member;
use App\Models\MembershipFeeEntry;
use App\Models\MembershipFeePrescription;
use App\Models\MembershipFeeYear;
use App\Models\User;
use App\Services\MembershipFeeReports;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('kassier', 'web'));
    $this->actingAs($user);

    $this->previous = MembershipFeeYear::create(['year' => 2025, 'name' => 'Beitrag 2025', 'default_amount' => 20, 'active' => false, 'max_reminders' => 3]);
    $this->year = MembershipFeeYear::create(['year' => 2026, 'name' => 'Beitrag 2026', 'default_amount' => 30, 'active' => true, 'max_reminders' => 3]);
});

function reportEntry(MembershipFeeYear $year, string $status, array $attributes = []): MembershipFeeEntry
{
    $member = Member::create(['gender' => 'm', 'name' => 'Max', 'surname' => 'Muster'.uniqid(), 'active' => 1]);

    return MembershipFeeEntry::create(['yearID' => $year->yearID, 'memberID' => $member->memberID, 'status' => $status, ...$attributes]);
}

function sendReminder(MembershipFeeEntry $entry, int $level, string $sentAt): void
{
    MembershipFeePrescription::create([
        'entryID' => $entry->entryID, 'memberID' => $entry->memberID, 'yearID' => $entry->yearID,
        'type' => 'reminder', 'reminder_level' => $level, 'file_path' => 'x.pdf', 'file_name' => 'x.pdf', 'sent_at' => $sentAt,
    ]);
}

it('compares target, paid, open and exempt fees per year with the payment rate', function () {
    reportEntry($this->previous, 'paid');
    reportEntry($this->previous, 'open');

    reportEntry($this->year, 'paid', ['amount' => 30]);
    reportEntry($this->year, 'paid', ['amount' => 30]);
    reportEntry($this->year, 'paid', ['amount' => 15]);
    reportEntry($this->year, 'pending', ['amount' => 25]);
    reportEntry($this->year, 'exempt');

    [$current, $previous] = app(MembershipFeeReports::class)->yearComparison();

    expect($current['year']->year)->toBe(2026)
        ->and($current['total'])->toBe(['count' => 4, 'amount' => 100.0])
        ->and($current['paid'])->toBe(['count' => 3, 'amount' => 75.0])
        ->and($current['open'])->toBe(['count' => 1, 'amount' => 25.0])
        ->and($current['exempt']['count'])->toBe(1)
        ->and($current['rate'])->toBe(75.0)
        ->and($current['rateChange'])->toBe(25.0)
        ->and($previous['rate'])->toBe(50.0)
        ->and($previous['rateChange'])->toBeNull();
});

it('splits paid fees by payment method', function () {
    reportEntry($this->year, 'paid', ['payment_method' => 'transfer']);
    reportEntry($this->year, 'paid', ['payment_method' => 'sepa', 'amount' => 25]);
    reportEntry($this->year, 'paid');
    reportEntry($this->year, 'open');

    $methods = app(MembershipFeeReports::class)->paymentMethods($this->year);

    expect($methods['transfer'])->toMatchArray(['count' => 1, 'amount' => 30.0])
        ->and($methods['sepa'])->toMatchArray(['count' => 1, 'amount' => 25.0])
        ->and($methods['manual'])->toMatchArray(['count' => 1, 'label' => 'Von Hand abgehakt']);
});

it('counts after which reminder fees were paid and which are still open', function () {
    reportEntry($this->year, 'paid', ['paid_at' => '2026-03-01']);

    $afterFirst = reportEntry($this->year, 'paid', ['paid_at' => '2026-05-10']);
    sendReminder($afterFirst, 1, '2026-05-01');
    sendReminder($afterFirst, 2, '2026-06-01');

    $afterSecond = reportEntry($this->year, 'paid', ['paid_at' => '2026-06-10']);
    sendReminder($afterSecond, 1, '2026-05-01');
    sendReminder($afterSecond, 2, '2026-06-01');

    $stillOpen = reportEntry($this->year, 'open');
    sendReminder($stillOpen, 1, '2026-05-01');

    $effect = app(MembershipFeeReports::class)->reminderEffect($this->year);

    expect($effect['paidAfter'])->toBe([0 => 1, 1 => 1, 2 => 1, 3 => 0])
        ->and($effect['openAfter'])->toBe([1 => 1, 2 => 0, 3 => 0]);
});

it('shows the reports tab with all three sections', function () {
    reportEntry($this->year, 'paid', ['payment_method' => 'transfer']);

    Livewire::test(MembershipFeesIndex::class)
        ->call('setTab', 'auswertung')
        ->assertSeeLivewire(Reports::class);

    Livewire::test(Reports::class, ['yearId' => $this->year->yearID])
        ->assertSee('Jahresvergleich')
        ->assertSee('Zahlungsart 2026')
        ->assertSee('Überweisung (Kontoauszug)')
        ->assertSee('Ohne Erinnerung bezahlt');
});
