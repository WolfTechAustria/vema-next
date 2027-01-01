<?php

use App\Enums\ClubProblemHint;
use App\Enums\ProblemKind;
use App\Livewire\Central\Admin\Problems;
use App\Livewire\Dashboard\Index;
use App\Mail\Central\PlatformProblemsMail;
use App\Models\ExternalContact;
use App\Models\PlatformAdmin;
use App\Models\PlatformProblem;
use App\Models\RecipientGroup;
use App\Models\Setting;
use App\Models\User;
use App\Services\ClubProblems;
use App\Services\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;
use Tests\TestCase;

/*
 * Probleme im Plattform-Admin (Modus "multi").
 */
uses(TestCase::class);

beforeEach(function () {
    bootMultiTenancyForTests();
    config(['tenancy.platform_admin_email' => 'betreiber@vemat.test']);
    $this->travelTo('2027-01-01 10:00:00');
    $this->club = createTenantWithDatabase('verein-a', 'Verein A');
});

afterEach(function () {
    app(TenantManager::class)->restore();
    shutdownMultiTenancyForTests();
});

function inClub(Closure $callback): mixed
{
    return app(TenantManager::class)->runFor(test()->club, $callback);
}

function failingClubCommand(Closure $handle): void
{
    Artisan::registerCommand(new class($handle) extends Command
    {
        protected $signature = 'test:failing';

        public function __construct(private Closure $run)
        {
            parent::__construct();
        }

        public function handle(): int
        {
            return ($this->run)($this);
        }
    });
}

describe('recording', function () {
    it('records an error page once per cause, without tokens and addresses', function () {
        Route::middleware('web')->get('/kaputt/test/{token}', fn () => throw new RuntimeException('Fehler für eva@example.test'));

        $this->get('http://verein-a.vemat.test/kaputt/test/geheim-1')->assertStatus(500);
        $this->get('http://verein-a.vemat.test/kaputt/test/geheim-2')->assertStatus(500);

        $problem = PlatformProblem::query()->sole();

        expect($problem->kind)->toBe(ProblemKind::Page)
            ->and($problem->tenant_id)->toBe($this->club->id)
            ->and($problem->title)->toBe('Fehlerseite bei „GET /kaputt/test/{token}“')
            ->and($problem->occurrences)->toBe(2)
            ->and($problem->details)->toContain('RuntimeException')->not->toContain('eva@example.test')->not->toContain('geheim');
    });

    it('does not record missing pages', function () {
        $this->get('http://verein-a.vemat.test/gibt/es/nicht')->assertNotFound();

        expect(PlatformProblem::query()->exists())->toBeFalse();
    });

    it('leaves out the values of failed queries', function () {
        inClub(fn () => rescue(fn () => DB::table('gibtsnicht')->where('name', 'Eva Muster')->get()));

        expect(PlatformProblem::query()->sole()->details)->toContain('gibtsnicht')->not->toContain('Eva Muster');
    });

    it('records the reason why a scheduled task failed for a club', function () {
        failingClubCommand(function (Command $command) {
            $command->warn('Keine Empfänger gefunden.');

            return Command::FAILURE;
        });

        // Nicht über $this->artisan(): das fängt auch die Ausgabe des inneren Befehls ab.
        $output = new BufferedOutput;

        expect(Artisan::call('tenants:run', ['artisanCommand' => 'test:failing'], $output))->toBe(Command::FAILURE)
            ->and($output->fetch())->toContain('Keine Empfänger gefunden.');

        $problem = PlatformProblem::query()->sole();

        expect($problem->kind)->toBe(ProblemKind::Task)
            ->and($problem->tenant_id)->toBe($this->club->id)
            ->and($problem->details)->toBe('Keine Empfänger gefunden.');
    });

    it('records a crashed task only once', function () {
        failingClubCommand(fn () => throw new RuntimeException('Absturz'));

        $this->artisan('tenants:run', ['artisanCommand' => 'test:failing'])->assertFailed();

        expect(PlatformProblem::query()->sole()->details)->toContain('Absturz');
    });

    it('records mail warnings but not rejected recipients', function () {
        inClub(function () {
            Log::warning('Rundschreiben wurde versendet, konnte aber nicht im IMAP-Gesendet-Ordner gespeichert werden.', ['error' => 'connection failed', 'email' => 'eva@example.test']);
            Log::error('Rundschreiben konnte nicht per E-Mail versendet werden.', ['error' => 'Expected response code "250" but got code "550", with message "550 Recipient address rejected"']);
            report(new UnexpectedResponseException('got code "550", with message "550 5.1.1 User unknown"', 550));
            Log::warning('Wartungsmodus beendet.');
        });

        expect(PlatformProblem::query()->sole())
            ->kind->toBe(ProblemKind::Mail)
            ->club_hint->toBeNull();
    });

    it('shows a resolved problem again when it returns', function () {
        $warn = fn () => inClub(fn () => Log::warning('Push-Benachrichtigung konnte nicht versendet werden.', ['error' => 'weg']));
        $warn();
        $warn();
        PlatformProblem::query()->sole()->update(['resolved_at' => now()]);
        $this->travel(1)->days();
        $warn();

        expect(PlatformProblem::query()->sole())
            ->resolved_at->toBeNull()
            ->occurrences->toBe(1)
            ->first_seen_at->toDateString()->toBe('2027-01-02');
    });
});

describe('platform admin', function () {
    beforeEach(function () {
        $this->actingAs(PlatformAdmin::create(['name' => 'Betreiber', 'email' => 'admin@vemat.test', 'password' => 'geheim-geheim-1']), 'platform');
        inClub(fn () => Log::warning('Push-Benachrichtigung konnte nicht versendet werden.', ['error' => 'weg']));
    });

    it('lists problems with their club and counts open ones in the menu', function () {
        $this->get('http://app.vemat.test/admin/probleme')
            ->assertOk()
            ->assertSee('Push-Benachrichtigung konnte nicht versendet werden')
            ->assertSee('Verein A')
            ->assertSeeInOrder(['Probleme', '1</span>'], false);
    });

    it('can tick problems off and reopen them', function () {
        $problem = PlatformProblem::query()->sole();

        $page = Livewire::test(Problems::class)->call('toggleResolved', $problem->id);
        expect($problem->fresh()->resolved_at)->not->toBeNull();

        $page->call('toggleResolved', $problem->id);
        expect($problem->fresh()->resolved_at)->toBeNull();
    });

    it('is not reachable without a platform login', function () {
        auth('platform')->logout();

        $this->get('http://app.vemat.test/admin/probleme')->assertRedirect('http://app.vemat.test/admin/login');
    });
});

it('mails new error pages at most once a day', function () {
    Mail::fake();
    Route::middleware('web')->get('/kaputt/test/seite', fn () => throw new RuntimeException('Absturz'));
    $visit = fn () => $this->get('http://verein-a.vemat.test/kaputt/test/seite');

    inClub(fn () => Log::warning('Push-Benachrichtigung konnte nicht versendet werden.', ['error' => 'weg']));
    $this->artisan('platform-problems:notify');
    Mail::assertNothingSent();

    $visit();
    $this->artisan('platform-problems:notify');
    $visit();
    $this->artisan('platform-problems:notify');
    Mail::assertSent(PlatformProblemsMail::class, 1);
    Mail::assertSent(PlatformProblemsMail::class, function (PlatformProblemsMail $mail) {
        $mail->assertSeeInHtml('Verein A');
        $mail->assertSeeInHtml('GET /kaputt/test/seite');

        return $mail->hasTo('betreiber@vemat.test') && $mail->problems->count() === 1;
    });

    $this->travel(25)->hours();
    $this->artisan('platform-problems:notify');
    Mail::assertSent(PlatformProblemsMail::class, 1);

    $visit();
    $this->artisan('platform-problems:notify');
    Mail::assertSent(PlatformProblemsMail::class, 2);
});

describe('hints for the club', function () {
    it('tells club admins about the empty birthday group until it is filled', function () {
        $this->artisan('tenants:run', ['artisanCommand' => 'birthdays:send-monthly-list'])->assertFailed();

        $problem = PlatformProblem::query()->sole();
        expect($problem->club_hint)->toBe(ClubProblemHint::BirthdayRecipients)
            ->and($problem->title)->toBe('Geburtstagsliste nicht verschickt');

        inClub(function () {
            $message = ClubProblemHint::BirthdayRecipients->message();

            $this->actingAs(User::factory()->admin()->create());
            Livewire::test(Index::class)->assertSee($message);

            $this->actingAs(User::factory()->create());
            Livewire::test(Index::class)->assertDontSee($message);

            $group = RecipientGroup::query()->firstOrCreate(['name' => Setting::current()->birthdayRecipientGroupName()]);
            $group->externalContacts()->attach(ExternalContact::query()->create(['name' => 'Eva', 'surname' => 'Muster', 'email' => 'eva@example.test']));

            expect(app(ClubProblems::class)->hints())->toBeEmpty();
        });

        expect($problem->fresh()->resolved_at)->not->toBeNull();
    });

    it('points out mailbox problems only for the club\'s own mailbox', function () {
        $warn = fn () => Log::warning('Mail wurde versendet, konnte aber nicht im IMAP-Gesendet-Ordner gespeichert werden.', ['error' => 'auth failed']);

        inClub($warn);
        expect(PlatformProblem::query()->sole()->club_hint)->toBeNull();

        inClub(function () use ($warn) {
            Setting::current()->update(['imap_host' => 'imap.example.test']);
            $warn();

            expect(app(ClubProblems::class)->hints())->toBe([ClubProblemHint::ImapAccount]);

            app(ClubProblems::class)->resolve(ClubProblemHint::ImapAccount);
            expect(app(ClubProblems::class)->hints())->toBeEmpty();
        });
    });
});
