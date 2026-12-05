<?php

use App\Livewire\DutyPlan\HelperOverview;
use App\Livewire\DutyPlan\Index as DutyPlanIndex;
use App\Livewire\DutyPlan\SetupWizard;
use App\Livewire\DutyPlan\Volunteers;
use App\Models\ActivityLog;
use App\Models\DutyPlan;
use App\Models\DutyPlanAbsence;
use App\Models\DutyPlanAssignment;
use App\Models\DutyPlanEvent;
use App\Models\DutyPlanRole;
use App\Models\DutyPlanVolunteer;
use App\Models\Member;
use App\Models\User;
use App\Services\DutyPlanStatistics;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-12-10 10:00:00');
    $this->actingAs(User::factory()->admin()->create(), 'web');

    $this->plan = DutyPlan::create(['name' => 'Winter', 'date_from' => '2026-11-01', 'date_to' => '2027-01-31']);
    $this->role = DutyPlanRole::create(['planID' => $this->plan->planID, 'name' => 'Bar', 'weekday_mask' => 127, 'required_helpers' => 1]);
});

function overviewHelper(string $name, string $surname): Member
{
    $member = Member::create(['gender' => 'w', 'name' => $name, 'surname' => $surname, 'active' => 1]);
    DutyPlanVolunteer::create(['planID' => test()->plan->planID, 'memberID' => $member->memberID, 'active' => 1, 'weekday_mask' => 127]);

    return $member;
}

function overviewDuty(string $date, ?Member $member = null, string $name = 'Bar'): DutyPlanEvent
{
    $event = DutyPlanEvent::create([
        'planID' => test()->plan->planID,
        'roleID' => test()->role->roleID,
        'duty_date' => $date,
        'duty_name' => $name,
        'required_helpers' => 1,
    ]);

    if ($member) {
        DutyPlanAssignment::create(['eventID' => $event->eventID, 'slot_no' => 1, 'memberID' => $member->memberID]);
    }

    return $event;
}

describe('page layout', function () {
    it('opens the assignment tab for the current month by default', function () {
        $anna = overviewHelper('Anna', 'Aigner');
        overviewDuty('2026-11-20', $anna, 'Novemberdienst');
        overviewDuty('2026-12-12', $anna, 'Dezemberdienst');

        Livewire::test(DutyPlanIndex::class)
            ->assertSet('tab', 'einteilung')
            ->assertSee('Dezember 2026')
            ->assertSee('Dezemberdienst')
            ->assertDontSee('Novemberdienst')
            ->call('shiftMonth', -1)
            ->assertSee('Novemberdienst')
            ->assertDontSee('Dezemberdienst');
    });

    it('preselects the running plan instead of the newest one', function () {
        $next = DutyPlan::create(['name' => 'Sommer', 'date_from' => '2027-05-01', 'date_to' => '2027-09-30']);

        Livewire::test(DutyPlanIndex::class)->assertSet('planId', $this->plan->planID);
        Livewire::test(Volunteers::class)->assertSet('planId', $this->plan->planID);

        $this->travelTo('2027-02-15 10:00:00');
        expect(DutyPlan::defaultPlan()->planID)->toBe($next->planID);

        $this->travelTo('2027-12-01 10:00:00');
        expect(DutyPlan::defaultPlan()->planID)->toBe($next->planID);
    });

    it('moves plan settings into their own tab', function () {
        Livewire::withQueryParams(['tab' => 'einstellungen'])
            ->test(DutyPlanIndex::class)
            ->assertSee('Plan und Zeitraum')
            ->assertSee('Hinweis im PDF')
            ->assertSee('Plan duplizieren oder löschen')
            ->assertDontSee('Automatisch einteilen');
    });

    it('filters open slots and helpers and edits one event at a time', function () {
        $anna = overviewHelper('Anna', 'Aigner');
        $berta = overviewHelper('Berta', 'Bauer');
        $full = overviewDuty('2026-12-12', $anna, 'Besetzt');
        $open = overviewDuty('2026-12-13', null, 'Unbesetzt');
        overviewDuty('2026-12-14', $berta, 'Bertas Dienst');

        Livewire::test(DutyPlanIndex::class)
            ->set('onlyOpen', true)
            ->assertSee('Unbesetzt')
            ->assertDontSee('Besetzt</div>', false)
            ->set('onlyOpen', false)
            ->set('filterHelper', 'member:'.$berta->memberID)
            ->assertSee('Bertas Dienst')
            ->assertDontSee('Unbesetzt')
            ->set('filterHelper', '')
            ->assertDontSee('Nicht besetzt')
            ->call('editEvent', $open->eventID)
            ->assertSet('editingEventId', $open->eventID)
            ->assertSeeHtml('assignment-'.$open->eventID.'-1')
            ->assertDontSeeHtml('assignment-'.$full->eventID.'-1');
    });

    it('shows the month as a calendar and edits a day', function () {
        $anna = overviewHelper('Anna', 'Aigner');
        $event = overviewDuty('2026-12-12', $anna);

        Livewire::test(DutyPlanIndex::class)
            ->call('setDisplay', 'kalender')
            ->assertSet('display', 'kalender')
            ->assertSee('Anna')
            ->call('editDate', '2026-12-12')
            ->assertSee('Samstag, 12.12.2026')
            ->assertSeeHtml('assignment-'.$event->eventID.'-1');
    });

    it('marks the first unfinished setup step', function () {
        overviewHelper('Anna', 'Aigner');

        $status = Livewire::test(DutyPlanIndex::class)->instance()->setupStatus;

        expect(collect($status)->pluck('done', 'key')->all())->toBe([
            'period' => true,
            'roles' => true,
            'volunteers' => true,
            'events' => false,
            'assignments' => false,
        ])->and(collect($status)->firstWhere('key', 'volunteers')['detail'])->toBe('1 aktiv');

        Livewire::test(DutyPlanIndex::class)->assertSeeHtml('aria-current="step"')->assertSee('Nächster Schritt');
    });

    it('opens the helper page for the plan from the link', function () {
        $other = DutyPlan::create(['name' => 'Sommer', 'date_from' => '2027-06-01', 'date_to' => '2027-08-31']);

        Livewire::withQueryParams(['plan' => $this->plan->planID])
            ->test(Volunteers::class)
            ->assertSet('planId', $this->plan->planID);
    });
});

describe('helper overview', function () {
    it('counts duties per helper and flags imbalances and absences', function () {
        $anna = overviewHelper('Anna', 'Aigner');
        $berta = overviewHelper('Berta', 'Bauer');
        $clara = overviewHelper('Clara', 'Christ');

        foreach (['2026-11-05', '2026-11-12', '2026-12-03', '2026-12-17', '2027-01-07'] as $date) {
            overviewDuty($date, $anna);
        }
        overviewDuty('2026-12-20', $berta);
        overviewDuty('2026-11-25', $clara);
        overviewDuty('2027-01-14', $clara);

        DutyPlanAbsence::create(['memberID' => $berta->memberID, 'date_from' => '2026-12-24', 'date_to' => '2027-01-06']);

        $rows = app(DutyPlanStatistics::class)->forPlan($this->plan->planID, '2026-11-01', '2027-01-31')->keyBy('name');

        expect($rows['Anna Aigner'])->toMatchArray(['total' => 5, 'done' => 3, 'upcoming' => 2, 'deviation' => 'high'])
            ->and($rows['Berta Bauer'])->toMatchArray(['total' => 1, 'deviation' => null, 'absences' => ['24.12. – 06.01.2027']])
            ->and($rows['Clara Christ'])->toMatchArray(['total' => 2, 'done' => 1, 'upcoming' => 1, 'deviation' => null])
            ->and($rows->keys()->first())->toBe('Anna Aigner');

        Livewire::test(HelperOverview::class, ['planId' => $this->plan->planID, 'dateFrom' => '2026-11-01', 'dateTo' => '2027-01-31'])
            ->assertSee('viele Dienste')
            ->assertSee('abwesend 24.12. – 06.01.2027');
    });
});

describe('setup wizard', function () {
    it('walks from the basics to an assigned plan', function () {
        $this->role->update(['weekday_mask' => 1 << 5]); // nur Samstag
        overviewHelper('Anna', 'Aigner');
        overviewHelper('Berta', 'Bauer');

        $wizard = Livewire::test(SetupWizard::class)
            ->assertSet('sourcePlanId', $this->plan->planID)
            ->set('name', 'Frühjahr 2027')
            ->set('dateFrom', '2027-03-01')
            ->set('dateTo', '2027-03-31')
            ->call('createPlan')
            ->assertHasNoErrors()
            ->assertSet('step', 2);

        $plan = DutyPlan::query()->where('name', 'Frühjahr 2027')->sole();

        expect($plan->roles()->count())->toBe(1)
            ->and(DutyPlanVolunteer::query()->where('planID', $plan->planID)->count())->toBe(2);

        $wizard->call('next')->assertSet('step', 3)
            ->call('next')->assertSet('step', 4)
            ->assertSee('voraussichtlich')
            ->call('generateEvents')
            ->assertSet('step', 5);

        expect(DutyPlanEvent::query()->where('planID', $plan->planID)->count())->toBe(4);

        $wizard->call('assign')->assertDispatched('duty-plan-ready', planId: $plan->planID);

        expect(DutyPlanAssignment::query()->whereHas('event', fn ($q) => $q->where('planID', $plan->planID))->count())->toBe(4)
            ->and(ActivityLog::query()->whereIn('action', ['duty.plan_created', 'duty.events_generated', 'duty.auto_assigned'])->count())->toBe(3);
    });

    it('requires a name and asks for roles before generating events', function () {
        $wizard = Livewire::test(SetupWizard::class)
            ->set('sourcePlanId', null)
            ->call('createPlan')
            ->assertHasErrors('name')
            ->set('name', 'Leer')
            ->call('createPlan')
            ->assertSet('step', 2)
            ->set('step', 4)
            ->call('generateEvents')
            ->assertHasErrors('step');

        expect(DutyPlanEvent::query()->count())->toBe(0);
    });

    it('shows the new plan on the page once the wizard is done', function () {
        $newPlan = DutyPlan::create(['name' => 'Neu', 'date_from' => '2027-02-01', 'date_to' => '2027-02-28']);

        Livewire::test(DutyPlanIndex::class)
            ->call('openWizard')
            ->assertSet('showWizard', true)
            ->dispatch('duty-plan-ready', planId: $newPlan->planID)
            ->assertSet('showWizard', false)
            ->assertSet('planId', $newPlan->planID)
            ->assertSet('tab', 'einteilung');
    });
});
