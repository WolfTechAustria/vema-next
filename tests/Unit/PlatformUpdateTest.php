<?php

use App\Enums\PlatformUpdateStatus;
use App\Livewire\Central\Admin\Updates;
use App\Mail\Central\PlatformUpdateMail;
use App\Models\PlatformAdmin;
use App\Models\PlatformUpdate;
use App\Models\TenantActivity;
use App\Models\User;
use App\Services\TenantManager;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

/*
 * Updates aus dem Plattform-Admin (Modus "multi"). Alle Schritte laufen als
 * Prozesse, die hier nie wirklich ausgeführt werden.
 */
uses(TestCase::class);

beforeEach(function () {
    bootMultiTenancyForTests();
    config(['tenancy.platform_admin_email' => 'betreiber@vemat.test']);
    Mail::fake();
    Process::preventStrayProcesses();
    $this->travelTo('2027-01-10 20:00:00');

    $this->admin = PlatformAdmin::create(['name' => 'Betreiber', 'email' => 'admin@vemat.test', 'password' => 'geheim-geheim-1']);
    $this->actingAs($this->admin, 'platform');
});

afterEach(function () {
    app(TenantManager::class)->restore();
    shutdownMultiTenancyForTests();
});

function pendingInstallation(array $attributes = []): PlatformUpdate
{
    return PlatformUpdate::create([
        'kind' => PlatformUpdate::INSTALL,
        'status' => PlatformUpdateStatus::Pending,
        'scheduled_for' => now(),
        'secret' => 'zugang-123',
        ...$attributes,
    ]);
}

/**
 * Fake für alle Prozesse; $failing ist ein Teil des Befehls, der scheitern soll.
 */
function fakeUpdateSteps(string $changedFiles = "app/a.php\n", ?string $failing = null): void
{
    test()->updateSteps = new ArrayObject;

    Process::fake(function ($process) use ($changedFiles, $failing) {
        $command = implode(' ', $process->command);

        foreach (['git merge', 'composer', 'npm install', 'npm run build', 'tenants:migrate', 'optimize:clear', 'artisan down', 'artisan up'] as $step) {
            if (str_contains($command, $step)) {
                test()->updateSteps->append($step);
            }
        }

        return match (true) {
            $failing !== null && str_contains($command, $failing) => Process::result(errorOutput: 'kaputt https://user:geheim@github.com/x', exitCode: 1),
            str_contains($command, 'git diff --name-only') => Process::result($changedFiles),
            default => Process::result('ok'),
        };
    });
}

/**
 * @return list<string> ausgeführte Schritte in Kurzform
 */
function recordedUpdateSteps(): array
{
    return test()->updateSteps->getArrayCopy();
}

describe('installing', function () {
    it('runs all steps in maintenance mode and reports the result', function () {
        fakeUpdateSteps();
        $update = pendingInstallation();

        $this->artisan('vema:update --pending')->assertSuccessful();

        expect(recordedUpdateSteps())->toBe(['artisan down', 'git merge', 'npm run build', 'tenants:migrate', 'optimize:clear', 'artisan up'])
            ->and($update->fresh()->status)->toBe(PlatformUpdateStatus::Succeeded)
            ->and($update->fresh()->log)->toContain('Oberfläche bauen');

        Mail::assertSent(PlatformUpdateMail::class, fn (PlatformUpdateMail $mail) => $mail->hasTo('betreiber@vemat.test') && $mail->hasSubject('[VEMA-Plattform] Update eingespielt'));
    });

    it('installs packages only when they changed', function () {
        fakeUpdateSteps("composer.lock\npackage-lock.json\n");
        pendingInstallation();

        $this->artisan('vema:update --pending');

        expect(recordedUpdateSteps())->toContain('composer', 'npm install');
    });

    it('does nothing when the version is current', function () {
        fakeUpdateSteps('');
        $update = pendingInstallation();

        $this->artisan('vema:update --pending');

        expect(recordedUpdateSteps())->toBe([])
            ->and($update->fresh()->status)->toBe(PlatformUpdateStatus::Succeeded);
    });

    it('goes back online when the new version could not be applied', function () {
        fakeUpdateSteps(failing: 'git merge');
        $update = pendingInstallation();

        $this->artisan('vema:update --pending');

        expect(recordedUpdateSteps())->toBe(['artisan down', 'git merge', 'artisan up'])
            ->and($update->fresh()->status)->toBe(PlatformUpdateStatus::Failed)
            ->and($update->fresh()->details['maintenance'])->toBeFalse();
    });

    it('stays in maintenance mode when a later step fails and sends the access link', function () {
        fakeUpdateSteps(failing: 'npm run build');
        $update = pendingInstallation();

        $this->artisan('vema:update --pending');

        expect(recordedUpdateSteps())->not->toContain('artisan up')
            ->and($update->fresh()->error)->toContain('Oberfläche bauen')
            ->and($update->fresh()->error.$update->fresh()->log)->not->toContain('geheim@');

        Mail::assertSent(PlatformUpdateMail::class, function (PlatformUpdateMail $mail) {
            $mail->assertSeeInHtml('http://app.vemat.test/zugang-123');

            return $mail->hasSubject('[VEMA-Plattform] Update fehlgeschlagen');
        });
    });

    it('waits for the planned time and never starts twice', function () {
        fakeUpdateSteps();
        $planned = pendingInstallation(['scheduled_for' => now()->addHour()]);

        $this->artisan('vema:update --pending');
        Process::assertNothingRan();

        $this->travelTo($planned->scheduled_for);
        expect($planned->claim())->toBeTrue()
            ->and($planned->claim())->toBeFalse();

        $this->artisan('vema:update --pending');
        Process::assertNothingRan();
    });
});

it('does not break the scheduler while the table is missing', function () {
    Schema::connection('landlord')->drop('platform_updates');

    expect(PlatformUpdate::hasDue())->toBeFalse();
});

describe('platform admin page', function () {
    it('is only available to platform admins', function () {
        auth('platform')->logout();

        $this->get('http://app.vemat.test/admin/updates')->assertRedirect('http://app.vemat.test/admin/login');
    });

    it('plans an update only with the correct password', function () {
        Livewire::test(Updates::class)
            ->set('password', 'falsch')
            ->call('install')
            ->assertHasErrors('password');

        expect(PlatformUpdate::count())->toBe(0);

        Livewire::test(Updates::class)
            ->set(['when' => 'time', 'time' => '2027-01-10T22:30', 'password' => 'geheim-geheim-1'])
            ->call('install')
            ->assertHasNoErrors()
            ->assertSee('10.01.2027, 22:30');

        expect(PlatformUpdate::sole()->scheduled_for->format('H:i'))->toBe('22:30');
    });

    it('accepts only one open request and can cancel it', function () {
        $update = pendingInstallation(['scheduled_for' => now()->addHour()]);

        Livewire::test(Updates::class)
            ->set('password', 'geheim-geheim-1')
            ->call('install')
            ->assertHasErrors('password')
            ->call('cancel', $update->id);

        expect(PlatformUpdate::sole()->status)->toBe(PlatformUpdateStatus::Canceled);
    });

    it('repeats a failed update completely with the same access', function () {
        pendingInstallation(['status' => PlatformUpdateStatus::Failed, 'started_at' => now(), 'finished_at' => now(), 'error' => 'Schritt fehlgeschlagen']);

        Livewire::test(Updates::class)
            ->assertSee('Schritt fehlgeschlagen')
            ->set('password', 'geheim-geheim-1')
            ->call('retry');

        $retry = PlatformUpdate::query()->latest('id')->first();

        expect($retry->forced)->toBeTrue()
            ->and($retry->secret)->toBe('zugang-123');
    });

    it('shows the result of a search', function () {
        Process::fake(function ($process) {
            $command = implode(' ', $process->command);

            return match (true) {
                str_contains($command, '--no-merges') => Process::result("Neue Vorschau\nFehler behoben\n"),
                str_contains($command, 'database/migrations') => Process::result("database/migrations/x.php\n"),
                str_contains($command, 'log -1') => Process::result('abc123 vom 09.01.2027 10:00'),
                default => Process::result(''),
            };
        });

        Livewire::test(Updates::class)->call('check');
        $this->artisan('vema:update --pending');

        Livewire::test(Updates::class)
            ->assertSee('abc123')
            ->assertSee('Neue Vorschau')
            ->assertSee('Dieses Update ändert die Datenbanken');

        Mail::assertNothingSent();
    });
});

it('announces an update shortly before it starts', function () {
    $url = 'http://verein-a.vemat.test/update-hinweis';

    $this->getJson($url)->assertOk()->assertExactJson(['at' => null, 'planned' => false])->assertCookieMissing(config('session.cookie'));

    pendingInstallation(['scheduled_for' => '2027-01-10 23:00:00']);
    $this->getJson($url)->assertJson(['planned' => false]);

    $this->travelTo('2027-01-10 21:30:00');
    $this->getJson($url)->assertExactJson(['at' => '23:00', 'planned' => true]);
});

it('counts signed-in people per club, but no visitors', function () {
    $club = createTenantWithDatabase('verein-a', 'Verein A');

    $this->get('http://verein-a.vemat.test/login');
    expect(TenantActivity::count())->toBe(0);

    $user = app(TenantManager::class)->runFor($club, fn () => User::factory()->admin()->create());
    $this->actingAs($user, 'web')->get('http://verein-a.vemat.test/dashboard')->assertOk()->assertSee('updateNotice');

    app(TenantManager::class)->restore();

    expect(TenantActivity::currentByClub()->sole())->toMatchArray(['club' => 'Verein A', 'staff' => 1, 'members' => 0]);

    $this->travel(16)->minutes();
    expect(TenantActivity::currentByClub())->toBeEmpty();
});
