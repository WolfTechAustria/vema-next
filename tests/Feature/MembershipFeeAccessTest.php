<?php

use App\Livewire\Members\Files as MemberFiles;
use App\Livewire\Members\Show;
use App\Models\Member;
use App\Models\MembershipFeeEntry;
use App\Models\MembershipFeePrescription;
use App\Models\MembershipFeeYear;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->year = MembershipFeeYear::create(['year' => 2026, 'name' => 'Beitrag 2026', 'default_amount' => 30, 'active' => true]);
    $this->member = Member::create(['gender' => 'm', 'name' => 'Max', 'surname' => 'Muster', 'active' => 1]);
    $this->entry = MembershipFeeEntry::create(['yearID' => $this->year->yearID, 'memberID' => $this->member->memberID, 'amount' => 30, 'status' => 'open']);
    $this->prescription = MembershipFeePrescription::create([
        'entryID' => $this->entry->entryID,
        'memberID' => $this->member->memberID,
        'yearID' => $this->year->yearID,
        'type' => 'prescription',
        'file_path' => 'x.pdf',
        'file_name' => 'x.pdf',
        'sent_at' => now(),
    ]);
});

function feeUser(?string $role = null): User
{
    $user = User::factory()->create();

    if ($role) {
        $user->assignRole(Role::findOrCreate($role, 'web'));
    }

    return $user;
}

it('blocks fee pages and documents for staff without the admin or kassier role', function (?string $role) {
    $this->actingAs(feeUser($role));

    $this->get(route('membership-fees.index'))->assertForbidden();
    $this->get(route('membership-fees.prescription', $this->entry))->assertForbidden();
    $this->get(route('membership-fees.open-overview', $this->year))->assertForbidden();
    $this->get(route('membership-fees.prescriptions.all', $this->year))->assertForbidden();
    $this->get(route('membership-fees.prescriptions.selected', ['entries' => $this->entry->entryID]))->assertForbidden();
    $this->get(route('membership-fees.reminders.selected', ['entries' => $this->entry->entryID]))->assertForbidden();
    $this->get(route('membership-fee-prescriptions.pdf', $this->prescription))->assertForbidden();
})->with(['no role' => [null], 'zeugwart' => ['zeugwart'], 'homepage' => ['homepage']]);

it('hides fees in the menu and on the member page for other staff', function () {
    $this->actingAs(feeUser());

    $this->get(route('members.show', $this->member))
        ->assertOk()
        ->assertDontSee(route('membership-fees.index'))
        ->assertDontSee('Noch keine Beitragsvorschreibungen')
        ->assertDontSee('Beitragsvorschreibung 2026');

    Livewire::test(MemberFiles::class, ['member' => $this->member])
        ->assertDontSee('Beitragsvorschreibungen')
        ->call('openFolder', 'fees')
        ->assertNotFound();
});

it('lets kassier open fees and see them on the member page', function () {
    $this->actingAs(feeUser('kassier'));

    $this->get(route('membership-fees.index'))->assertOk();

    $this->get(route('members.show', $this->member))
        ->assertOk()
        ->assertSee(route('membership-fees.index'))
        ->assertSee('Beitragsvorschreibungen');

    Livewire::test(MemberFiles::class, ['member' => $this->member])
        ->assertSee('Beitragsvorschreibung 2026')
        ->call('openFolder', 'fees')
        ->assertSet('folder', 'fees');
});

it('lists fee letters on the member page as compact cards on phones', function () {
    $this->actingAs(feeUser('kassier'));

    Livewire::test(Show::class, ['member' => $this->member])
        ->assertSeeHtml('prescription-card-'.$this->prescription->prescriptionID)
        ->assertSeeHtml('hidden overflow-x-auto sm:block');
});
