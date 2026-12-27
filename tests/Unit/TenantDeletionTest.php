<?php

use App\Enums\TenantStatus;
use App\Http\Controllers\Auth\SupportLoginController;
use App\Livewire\Admin\Settings\DeleteClub;
use App\Livewire\Central\Admin\TenantDetail;
use App\Mail\Central\PlatformNotificationMail;
use App\Mail\Central\TenantDeletionMail;
use App\Models\PlatformAdmin;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Billing\StripeGateway;
use App\Services\DemoMode;
use App\Services\TenantManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Mockery\MockInterface;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/*
 * Löschung durch den Verein selbst (Modus "multi"), mit 14 Tagen Frist.
 */
uses(TestCase::class);

beforeEach(function () {
    bootMultiTenancyForTests();

    config(['tenancy.platform_admin_email' => 'betreiber@vemat.test']);
    Mail::fake();
    $this->travelTo('2027-01-10 10:00:00');

    $this->stripe = $this->mock(StripeGateway::class);
    $this->club = createTenantWithDatabase('verein-a', 'Verein A', ['contact_email' => 'obfrau@verein-a.test']);
    $this->other = createTenantWithDatabase('verein-b', 'Verein B');
});

afterEach(function () {
    app(TenantManager::class)->restore();
    shutdownMultiTenancyForTests();
});

function deletionPage(string $role = 'admin'): Testable
{
    app(TenantManager::class)->apply(test()->club);

    $user = User::factory()->create(['email' => 'admin@verein-a.test', 'password' => Hash::make('geheimes-passwort')]);
    $user->assignRole(Role::findOrCreate($role, 'web'));

    return Livewire::actingAs($user)->test(DeleteClub::class);
}

/**
 * Löschung beantragen; liefert den Link zur Wiederherstellung aus der E-Mail.
 */
function requestDeletion(): string
{
    deletionPage()
        ->set('confirmation', 'verein-a')
        ->set('password', 'geheimes-passwort')
        ->call('deleteClub')
        ->assertHasNoErrors()
        ->assertRedirect();

    auth()->guard('web')->forgetUser();
    session()->flush();
    app(TenantManager::class)->restore();

    return Mail::sent(TenantDeletionMail::class)->first()->restoreUrl;
}

function clubWithSubscription(array $subscription = []): void
{
    test()->club->update(['stripe_id' => 'cus_a']);
    test()->stripe->shouldReceive('expireOpenCheckouts');
    test()->stripe->shouldReceive('liveSubscriptions')->with('cus_a')->andReturn([['id' => 'sub_a', 'cancel_at_period_end' => false, 'cancel_at' => null, ...$subscription]]);
}

describe('request', function () {
    it('locks the club at once and informs contact, admins and operator', function () {
        requestDeletion();

        $club = $this->club->fresh();

        expect($club->status)->toBe(TenantStatus::Deleting)
            ->and($club->deletion_due_at->format('Y-m-d H:i'))->toBe('2027-01-24 10:00')
            ->and(is_file($club->database))->toBeTrue();

        Mail::assertSent(TenantDeletionMail::class, 2);
        Mail::assertSent(TenantDeletionMail::class, fn (TenantDeletionMail $mail) => $mail->hasTo('obfrau@verein-a.test'));
        Mail::assertSent(TenantDeletionMail::class, fn (TenantDeletionMail $mail) => $mail->hasTo('admin@verein-a.test'));
        Mail::assertSent(PlatformNotificationMail::class, fn (PlatformNotificationMail $mail) => $mail->hasTo('betreiber@vemat.test') && $mail->event === 'Löschung beantragt');

        $this->get('http://verein-a.vemat.test/login')->assertForbidden()->assertSee('24.01.2027');
        $this->get('http://verein-b.vemat.test/login')->assertOk();
    });

    it('requires the address and the own password', function () {
        deletionPage()
            ->set('confirmation', 'verein-b')->set('password', 'geheimes-passwort')
            ->call('deleteClub')->assertHasErrors('confirmation')
            ->set('confirmation', 'verein-a')->set('password', 'falsch')
            ->call('deleteClub')->assertHasErrors('password');

        expect($this->club->fresh()->status)->toBe(TenantStatus::Active);
    });

    it('blocks guessing the password', function () {
        $page = deletionPage()->set('confirmation', 'verein-a');

        foreach (range(1, 5) as $attempt) {
            $page->set('password', 'falsch')->call('deleteClub');
        }

        $page->set('password', 'geheimes-passwort')->call('deleteClub')->assertHasErrors('password');

        expect($this->club->fresh()->status)->toBe(TenantStatus::Active);
    });

    it('is reserved for admins', function () {
        deletionPage('kassier')
            ->set('confirmation', 'verein-a')->set('password', 'geheimes-passwort')
            ->call('deleteClub')->assertForbidden();
    });

    it('is blocked for a support login', function () {
        session([SupportLoginController::SESSION_KEY => 'Betreiber']);

        deletionPage()->assertSee('Bei einer Support-Anmeldung')->call('deleteClub')->assertForbidden();
    });

    it('is blocked in test mode', function () {
        $page = deletionPage();
        $this->mock(DemoMode::class, function (MockInterface $mock): void {
            $mock->shouldIgnoreMissing();
            $mock->shouldReceive('isActive')->andReturnTrue();
        });

        $page->call('deleteClub')->assertForbidden();
    });
});

describe('restore', function () {
    it('restores the club only after confirming, until the deadline', function () {
        $restoreUrl = requestDeletion();
        $this->travelTo('2027-01-24 09:59:00');

        $this->get($restoreUrl)->assertOk()->assertSee('Verein wiederherstellen');
        expect($this->club->fresh()->status)->toBe(TenantStatus::Deleting);

        $this->post($restoreUrl)->assertRedirect('http://verein-a.vemat.test/login');

        expect($this->club->fresh())
            ->status->toBe(TenantStatus::Active)
            ->deletion_due_at->toBeNull();

        $this->get('http://verein-a.vemat.test/login')->assertOk();
        $this->post($restoreUrl)->assertNotFound();

        $this->travelTo('2027-02-10 10:00:00');
        $this->artisan('tenants:prune-deleted')->assertSuccessful();
        expect($this->club->fresh())->not->toBeNull();
    });

    it('is impossible after the deadline, even before the data is deleted', function () {
        $restoreUrl = requestDeletion();
        $this->travelTo('2027-01-24 10:00:00');

        $this->get($restoreUrl)->assertNotFound();
        $this->post($restoreUrl)->assertNotFound();

        expect($this->club->fresh()->status)->toBe(TenantStatus::Deleting);
    });

    it('can be done by the operator, but not by unlocking', function () {
        requestDeletion();
        $operator = PlatformAdmin::create(['name' => 'Betreiber', 'email' => 'office@vemat.test', 'password' => 'ein-sehr-sicheres-passwort']);
        $page = Livewire::actingAs($operator, 'platform')->test(TenantDetail::class, ['tenant' => $this->club->fresh()]);

        $page->assertSee('Löschung beantragt')->call('reactivate');
        expect($this->club->fresh()->status)->toBe(TenantStatus::Deleting);

        $page->call('restoreTenant');
        expect($this->club->fresh()->status)->toBe(TenantStatus::Active);
    });
});

describe('subscription', function () {
    it('is canceled with the request and resumed with the restoration', function () {
        clubWithSubscription();
        $this->stripe->shouldReceive('cancelAtPeriodEnd')->once()->with('sub_a');
        $this->stripe->shouldReceive('resumeSubscription')->once()->with('sub_a');

        $this->post(requestDeletion())->assertRedirect();
    });

    it('stays canceled when the club had canceled it before', function () {
        clubWithSubscription(['cancel_at_period_end' => true]);
        $this->stripe->shouldNotReceive('cancelAtPeriodEnd');
        $this->stripe->shouldNotReceive('resumeSubscription');

        $this->post(requestDeletion())->assertRedirect();

        expect($this->club->fresh()->status)->toBe(TenantStatus::Active);
    });

    it('leaves the club untouched when Stripe cannot be reached', function () {
        clubWithSubscription();
        $this->stripe->shouldReceive('cancelAtPeriodEnd')->andThrow(new RuntimeException('Stripe nicht erreichbar'));

        deletionPage()
            ->set('confirmation', 'verein-a')->set('password', 'geheimes-passwort')
            ->call('deleteClub')
            ->assertNoRedirect()
            ->assertSee('es wurde nichts gelöscht');

        expect($this->club->fresh()->status)->toBe(TenantStatus::Active);
        Mail::assertNothingSent();
    });

    it('does not prevent the restoration when Stripe cannot be reached', function () {
        clubWithSubscription();
        $this->stripe->shouldReceive('cancelAtPeriodEnd');
        $this->stripe->shouldReceive('resumeSubscription')->andThrow(new RuntimeException('Stripe nicht erreichbar'));

        $this->post(requestDeletion())->assertRedirect();

        expect($this->club->fresh()->status)->toBe(TenantStatus::Active);
        Mail::assertSent(PlatformNotificationMail::class, fn (PlatformNotificationMail $mail) => str_contains((string) $mail->details, 'nicht zurückgenommen'));
    });
});

describe('final deletion', function () {
    it('removes everything of the club after 14 days and nothing of others', function () {
        // Verein 10 usw. dürfen beim Leeren des Caches von Verein 1 nicht betroffen sein.
        $cache = DB::connection('landlord')->table('cache');
        $prefix = config('cache.prefix').'tenant_'.$this->club->id;
        $cache->insert([
            ['key' => $prefix.'_x', 'value' => '', 'expiration' => 0],
            ['key' => $prefix.'0_x', 'value' => '', 'expiration' => 0],
        ]);

        foreach ([$this->club, $this->other] as $tenant) {
            File::ensureDirectoryExists($tenant->storagePath('private'));
            DB::connection('landlord')->table('tenant_mail_usage')->insert(['tenant_id' => $tenant->id, 'month' => '2027-01', 'sent' => 1]);
        }

        requestDeletion();

        $this->travelTo('2027-01-24 09:59:00');
        $this->artisan('tenants:prune-deleted')->assertSuccessful();
        expect(is_file($this->club->database))->toBeTrue();

        $this->travelTo('2027-01-24 10:00:00');
        $this->artisan('tenants:prune-deleted')->assertSuccessful();

        expect(Tenant::query()->pluck('slug')->all())->toBe(['verein-b'])
            ->and(is_file($this->club->database))->toBeFalse()
            ->and(is_dir($this->club->storagePath()))->toBeFalse()
            ->and(is_file($this->other->database))->toBeTrue()
            ->and(is_dir($this->other->storagePath()))->toBeTrue()
            ->and(DB::connection('landlord')->table('tenant_mail_usage')->pluck('tenant_id')->all())->toBe([$this->other->id])
            ->and(DB::connection('landlord')->table('cache')->where('key', 'like', '%_x')->pluck('key')->all())->toBe([$prefix.'0_x']);

        Mail::assertSent(TenantDeletionMail::class, fn (TenantDeletionMail $mail) => $mail->step === TenantDeletionMail::COMPLETED
            && $mail->hasTo('obfrau@verein-a.test')
            && str_contains($mail->render(), 'endgültig gelöscht'));
    });

    it('is tried again after an error', function () {
        requestDeletion();
        $this->club->update(['stripe_id' => 'cus_a']);
        $this->travelTo('2027-01-25 04:15:00');

        $this->stripe->shouldReceive('liveSubscriptions')->once()->andThrow(new RuntimeException('Stripe nicht erreichbar'));
        $this->artisan('tenants:prune-deleted')->assertFailed();

        expect($this->club->fresh())->not->toBeNull();
        Mail::assertSent(PlatformNotificationMail::class, fn (PlatformNotificationMail $mail) => $mail->event === 'Löschen fehlgeschlagen');

        $this->stripe->shouldReceive('liveSubscriptions')->once()->andReturn([]);
        $this->artisan('tenants:prune-deleted')->assertSuccessful();

        expect(Tenant::find($this->club->id))->toBeNull();
    });
});
