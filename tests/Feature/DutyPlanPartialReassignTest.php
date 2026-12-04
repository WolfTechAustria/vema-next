<?php

use App\Enums\DutySwapStatus;
use App\Livewire\DutyPlan\Index as DutyPlanIndex;
use App\Mail\DutyPlanChangedMail;
use App\Models\ActivityLog;
use App\Models\DutyPlan;
use App\Models\DutyPlanAbsence;
use App\Models\DutyPlanAssignment;
use App\Models\DutyPlanEvent;
use App\Models\DutyPlanRole;
use App\Models\DutyPlanVolunteer;
use App\Models\DutySwapRequest;
use App\Models\Member;
use App\Models\MemberEmail;
use App\Models\User;
use App\Services\DutyPlanAssignmentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();
    $this->travelTo('2026-12-01 10:00:00');

    $this->plan = DutyPlan::create(['name' => 'Winter', 'date_from' => '2026-12-01', 'date_to' => '2026-12-31']);
    $this->role = DutyPlanRole::create(['planID' => $this->plan->planID, 'name' => 'Bar', 'weekday_mask' => 127, 'required_helpers' => 1]);
    $this->service = app(DutyPlanAssignmentService::class);
});

function reassignHelper(string $surname): Member
{
    $member = Member::create(['gender' => 'w', 'name' => 'Vorname', 'surname' => $surname, 'active' => 1]);
    MemberEmail::create(['memberID' => $member->memberID, 'email' => strtolower($surname).'@example.test']);
    DutyPlanVolunteer::create(['planID' => test()->plan->planID, 'memberID' => $member->memberID, 'active' => 1, 'weekday_mask' => 127]);

    return $member;
}

/**
 * Ein Bar-Dienst pro Tag, jeweils mit dem angegebenen Helfer besetzt.
 *
 * @param  array<string, Member>  $assignments  Datum => Helfer
 */
function reassignDuties(array $assignments): void
{
    foreach ($assignments as $date => $member) {
        $event = DutyPlanEvent::create([
            'planID' => test()->plan->planID,
            'roleID' => test()->role->roleID,
            'duty_date' => $date,
            'duty_name' => 'Bar',
            'required_helpers' => 1,
        ]);

        DutyPlanAssignment::create(['eventID' => $event->eventID, 'slot_no' => 1, 'memberID' => $member->memberID]);
    }
}

/**
 * @return array<string, int> Datum => memberID
 */
function assignedMembers(): array
{
    return DutyPlanAssignment::query()
        ->with('event')
        ->get()
        ->mapWithKeys(fn (DutyPlanAssignment $assignment) => [$assignment->event->duty_date->toDateString() => $assignment->memberID])
        ->sortKeys()
        ->all();
}

it('replaces only the duties of an absent helper and keeps earlier days', function () {
    [$anna, $berta, $clara] = [reassignHelper('Anna'), reassignHelper('Berta'), reassignHelper('Clara')];

    reassignDuties([
        '2026-12-02' => $anna, '2026-12-08' => $berta, '2026-12-14' => $clara,
        '2026-12-20' => $anna, '2026-12-26' => $berta, '2026-12-30' => $clara,
    ]);
    $before = assignedMembers();
    $earlyIDs = DutyPlanAssignment::query()->whereHas('event', fn ($q) => $q->where('duty_date', '<', '2026-12-10'))->pluck('assignmentID')->all();

    // Anna fällt ab dem Stichtag aus – ihr früherer Dienst am 2.12. bleibt.
    DutyPlanAbsence::create(['memberID' => $anna->memberID, 'date_from' => '2026-12-10', 'date_to' => '2026-12-31']);

    $result = $this->service->reassignFrom($this->plan->planID, '2026-12-01', '2026-12-31', '2026-12-10');
    $after = assignedMembers();

    expect($after['2026-12-20'])->not->toBe($anna->memberID)
        ->and(collect($after)->except('2026-12-20')->all())->toBe(collect($before)->except('2026-12-20')->all())
        ->and(DutyPlanAssignment::query()->whereIn('assignmentID', $earlyIDs)->count())->toBe(2)
        ->and($result['changes'])->toHaveCount(2);
});

it('moves only as many duties as needed to balance a new helper', function () {
    [$anna, $berta] = [reassignHelper('Anna'), reassignHelper('Berta')];

    reassignDuties([
        '2026-12-02' => $anna, '2026-12-05' => $berta, '2026-12-11' => $anna, '2026-12-14' => $berta,
        '2026-12-17' => $anna, '2026-12-20' => $berta, '2026-12-23' => $anna, '2026-12-26' => $berta,
        '2026-12-29' => $anna,
    ]);

    // Clara kommt neu dazu und hat noch keinen Dienst.
    $clara = reassignHelper('Clara');

    $result = $this->service->reassignFrom($this->plan->planID, '2026-12-01', '2026-12-31', '2026-12-10');
    $counts = collect(assignedMembers())->countBy();

    // 9 Dienste auf 3 Helfer: jede bekommt 3 – Anna gibt 2 ab, Berta 1.
    expect($counts[$anna->memberID])->toBe(3)
        ->and($counts[$berta->memberID])->toBe(3)
        ->and($counts[$clara->memberID])->toBe(3)
        ->and($result['changes'])->toHaveCount(3)
        ->and(collect($result['changes'])->pluck('reason')->unique()->all())->toBe(['balance'])
        ->and(collect($result['changes'])->every(fn ($change) => $change['date'] >= '2026-12-10'))->toBeTrue();
});

it('changes nothing when the plan is valid and fair', function () {
    [$anna, $berta] = [reassignHelper('Anna'), reassignHelper('Berta')];

    reassignDuties(['2026-12-11' => $anna, '2026-12-15' => $berta, '2026-12-19' => $anna, '2026-12-23' => $berta]);
    $before = assignedMembers();

    $result = $this->service->reassignFrom($this->plan->planID, '2026-12-01', '2026-12-31', '2026-12-10');

    expect($result['changes'])->toBe([])
        ->and(assignedMembers())->toBe($before)
        ->and($this->service->notifyAffectedHelpers($this->plan, $result['changes']))->toBe(0);

    Mail::assertNothingSent();
});

it('keeps duties with an open swap request out of the balancing', function () {
    [$anna, $berta] = [reassignHelper('Anna'), reassignHelper('Berta')];
    reassignDuties(['2026-12-12' => $anna, '2026-12-18' => $anna, '2026-12-24' => $anna]);
    $clara = reassignHelper('Clara');

    $protected = DutyPlanAssignment::query()->whereHas('event', fn ($q) => $q->whereDate('duty_date', '2026-12-18'))->sole();
    DutySwapRequest::factory()->create(['assignmentID' => $protected->assignmentID, 'requesterID' => $anna->memberID]);

    $this->service->reassignFrom($this->plan->planID, '2026-12-01', '2026-12-31', '2026-12-10');

    expect($protected->fresh()?->memberID)->toBe($anna->memberID)
        ->and(collect(assignedMembers())->countBy()->all())
        ->toEqual([$anna->memberID => 1, $berta->memberID => 1, $clara->memberID => 1]);
});

it('marks the open swap request of an invalid duty as obsolete', function () {
    $anna = reassignHelper('Anna');
    reassignHelper('Berta');
    reassignDuties(['2026-12-18' => $anna]);

    $assignment = DutyPlanAssignment::query()->sole();
    $swap = DutySwapRequest::factory()->create(['assignmentID' => $assignment->assignmentID, 'requesterID' => $anna->memberID]);

    DutyPlanAbsence::create(['memberID' => $anna->memberID, 'date_from' => '2026-12-18', 'date_to' => '2026-12-18']);

    $this->service->reassignFrom($this->plan->planID, '2026-12-01', '2026-12-31', '2026-12-10');

    expect($swap->fresh()->status)->toBe(DutySwapStatus::Obsolete)
        ->and(assignedMembers()['2026-12-18'])->not->toBe($anna->memberID);
});

it('respects the required skill when replacing and balancing', function () {
    $skillID = DB::table('tb_skills')->insertGetId(['name' => 'Schankberechtigung']);
    $this->role->update(['requiredSkillID' => $skillID]);

    [$anna, $berta, $clara] = [reassignHelper('Anna'), reassignHelper('Berta'), reassignHelper('Clara')];
    DB::table('tb_skill_members')->insert([
        ['skillID' => $skillID, 'memberID' => $anna->memberID],
        ['skillID' => $skillID, 'memberID' => $berta->memberID],
    ]);

    reassignDuties(['2026-12-12' => $anna, '2026-12-18' => $anna, '2026-12-24' => $anna, '2026-12-30' => $anna]);

    $this->service->reassignFrom($this->plan->planID, '2026-12-01', '2026-12-31', '2026-12-10');

    // Clara hat die Fähigkeit nicht und bekommt nichts, Anna und Berta teilen sich die Dienste.
    expect(collect(assignedMembers())->countBy()->all())
        ->toEqual([$anna->memberID => 2, $berta->memberID => 2])
        ->and(in_array($clara->memberID, assignedMembers(), true))->toBeFalse();
});

it('mails each affected helper once with new and removed duties', function () {
    [$anna, $berta] = [reassignHelper('Anna'), reassignHelper('Berta')];
    reassignDuties(['2026-12-12' => $anna, '2026-12-18' => $anna, '2026-12-24' => $berta]);

    DutyPlanAbsence::create(['memberID' => $anna->memberID, 'date_from' => '2026-12-18', 'date_to' => '2026-12-18']);

    $result = $this->service->reassignFrom($this->plan->planID, '2026-12-01', '2026-12-31', '2026-12-10');

    expect($this->service->notifyAffectedHelpers($this->plan, $result['changes']))->toBe(2);

    Mail::assertSent(DutyPlanChangedMail::class, 2);
    Mail::assertSent(DutyPlanChangedMail::class, fn (DutyPlanChangedMail $mail) => $mail->hasTo('anna@example.test')
        && $mail->added === [] && count($mail->removed) === 1 && str_contains($mail->removed[0], '18.12.2026'));
    Mail::assertSent(DutyPlanChangedMail::class, fn (DutyPlanChangedMail $mail) => $mail->hasTo('berta@example.test')
        && count($mail->added) === 1 && $mail->removed === []);
});

describe('duty plan page', function () {
    beforeEach(function () {
        $this->actingAs(User::factory()->admin()->create(), 'web');
    });

    it('asks how to proceed when the period is already assigned', function () {
        $anna = reassignHelper('Anna');
        reassignHelper('Berta');
        reassignDuties(['2026-12-12' => $anna, '2026-12-18' => $anna, '2026-12-24' => $anna]);

        Livewire::test(DutyPlanIndex::class)
            ->call('selectPlan', $this->plan->planID)
            ->call('startAutoAssign')
            ->assertSet('showAssignChoice', true)
            ->assertSet('reassignFrom', '2026-12-02')
            ->assertSee('Ab Datum anpassen')
            ->set('reassignFrom', '2027-01-15')
            ->call('partialAutoAssign')
            ->assertHasErrors('reassignFrom')
            ->set('reassignFrom', '2026-12-15')
            ->call('partialAutoAssign')
            ->assertHasNoErrors()
            ->assertSet('showAssignChoice', false)
            ->assertSee('Änderungen der letzten Anpassung');

        expect(DutyPlanAssignment::query()->whereHas('event', fn ($q) => $q->whereDate('duty_date', '2026-12-12'))->sole()->memberID)
            ->toBe($anna->memberID)
            ->and(ActivityLog::query()->where('action', 'duty.partial_reassigned')->exists())->toBeTrue();
    });

    it('assigns directly when nothing is assigned yet', function () {
        $this->mock(DutyPlanAssignmentService::class)
            ->shouldReceive('assign')
            ->once()
            ->andReturn(['assigned' => 4, 'unfilled' => 0, 'group_violations' => []]);

        Livewire::test(DutyPlanIndex::class)
            ->call('selectPlan', $this->plan->planID)
            ->call('startAutoAssign')
            ->assertSet('showAssignChoice', false);
    });
});
