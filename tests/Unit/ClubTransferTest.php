<?php

use App\Enums\TenantStatus;
use App\Models\BankTransaction;
use App\Models\HomepageSetting;
use App\Models\Member;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\User;
use App\Services\ClubTransfer\ClubExporter;
use App\Services\DemoMode;
use App\Services\TenantManager;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/*
 * Umzug einer eigenen Installation auf die Plattform. Als alte Installation
 * dient ein Verein, dessen Daten mit einem anderen APP_KEY verschlüsselt sind.
 */
uses(TestCase::class);

const ARCHIVE_PASSWORD = 'umzug-test';

beforeEach(function () {
    bootMultiTenancyForTests();

    $this->platformKey = config('app.key');
    $this->archive = $this->tenancyDirectory.'/umzug.zip';

    useAppKey('base64:'.base64_encode(Encrypter::generateKey('aes-256-cbc')));

    $source = createTenantWithDatabase('altes-system', 'SG Musterdorf');

    app(TenantManager::class)->runFor($source, function () {
        Setting::current()->update(['email' => 'obmann@musterdorf.test', 'imap_host' => 'imap.musterdorf.test', 'imap_password' => 'postfach']);
        HomepageSetting::query()->firstOrCreate([])->update(['mail_posts_password' => 'beitraege']);
        User::query()->first()->forceFill(['two_factor_secret' => 'GEHEIM'])->save();
        Member::create(['gender' => 'm', 'name' => 'Jörg', 'surname' => 'Größwang', 'active' => 1]);
        BankTransaction::query()->insert([
            'import_hash' => 'a',
            'booking_date' => '2026-12-01',
            'amount' => '45.10',
            'debtor_iban' => Crypt::encryptString('AT611904300234573201'),
            'debtor_iban_hash' => BankTransaction::ibanHash('AT611904300234573201'),
        ]);
        Storage::disk('local')->put('members/1/Beitritt Größwang.pdf', 'Beitrittserklärung');
        Storage::disk('branding')->put('logo.png', "\x89PNG\xff");
        config(['mail.from' => ['address' => 'verein@musterdorf.test', 'name' => 'SG Musterdorf']]);

        app(ClubExporter::class)->export($this->archive, ARCHIVE_PASSWORD);
    });

    useAppKey($this->platformKey);
});

afterEach(function () {
    app(TenantManager::class)->restore();
    shutdownMultiTenancyForTests();
});

function useAppKey(string $key): void
{
    config(['app.key' => $key]);
    app()->forgetInstance('encrypter');
    Crypt::clearResolvedInstance('encrypter');
}

/**
 * @param  array<string, mixed>  $options
 */
function importClub(array $options = []): mixed
{
    return test()->artisan('tenants:import', [
        'archive' => test()->archive,
        'slug' => 'sg-musterdorf',
        '--password' => ARCHIVE_PASSWORD,
        ...$options,
    ]);
}

function importedClub(): Tenant
{
    return Tenant::query()->where('slug', 'sg-musterdorf')->sole();
}

it('moves the data and files and encrypts them with the key of the platform', function () {
    importClub()->assertSuccessful()->run();

    $club = importedClub();

    expect($club->status)->toBe(TenantStatus::Active)
        ->and($club->rehearsal_email)->toBeNull()
        ->and($club->contact_email)->toBe('obmann@musterdorf.test');

    app(TenantManager::class)->runFor($club, function () {
        $transaction = BankTransaction::query()->sole();

        expect(Member::query()->where('surname', 'Größwang')->value('name'))->toBe('Jörg')
            ->and($transaction->debtor_iban)->toBe('AT611904300234573201')
            ->and($transaction->debtor_iban_hash)->toBe(BankTransaction::ibanHash('AT611904300234573201'))
            ->and($transaction->amount)->toBe('45.10')
            ->and(User::query()->first()->two_factor_secret)->toBe('GEHEIM')
            ->and(Setting::current()->imap_password)->toBe('postfach')
            ->and(Setting::current()->mail_from_address)->toBe('verein@musterdorf.test')
            ->and(HomepageSetting::query()->first()->mail_posts_password)->toBe('beitraege')
            ->and(Storage::disk('local')->get('members/1/Beitritt Größwang.pdf'))->toBe('Beitrittserklärung')
            ->and(Storage::disk('branding')->get('logo.png'))->toBe("\x89PNG\xff");
    });
});

it('keeps a rehearsal copy away from members, mailboxes and scheduled jobs', function () {
    importClub(['--test-mail' => 'test@vemat.test'])->assertSuccessful()->run();

    $manager = app(TenantManager::class);

    $manager->runFor(importedClub(), function () {
        Mail::mailer('array')->raw('Hallo', fn ($message) => $message->to('mitglied@musterdorf.test')->cc('zweites@musterdorf.test')->subject('Test'));
        app(DemoMode::class)->redirectMailTo(null);

        expect(config('mail.to.address'))->toBe('test@vemat.test')
            ->and(Setting::current()->imap_password)->toBeNull()
            ->and(HomepageSetting::query()->first()->mail_posts_password)->toBeNull();

        Mail::mailer('array')->raw('Hallo', fn ($message) => $message->to('mitglied@musterdorf.test')->cc('zweites@musterdorf.test')->subject('Test'));

        expect(Mail::mailer('array')->getSymfonyTransport()->messages()
            ->flatMap(fn ($sent) => $sent->getEnvelope()->getRecipients())
            ->map->getAddress()->unique()->values()->all())->toBe(['test@vemat.test']);
    });

    $visited = [];
    $manager->eachAccessible(function (Tenant $tenant) use (&$visited) {
        $visited[] = $tenant->slug;
    });

    expect($visited)->toBe(['altes-system'])
        ->and(config('mail.to'))->toBeNull();

    $this->get('http://sg-musterdorf.vemat.test/login')->assertOk();
});

it('replaces a rehearsal copy but never a real club', function () {
    importClub(['--test-mail' => 'test@vemat.test'])->assertSuccessful()->run();

    app(TenantManager::class)->runFor(importedClub(), function () {
        Member::create(['gender' => 'm', 'name' => 'Nur', 'surname' => 'Probe', 'active' => 1]);
        Storage::disk('local')->put('probe.txt', 'x');
    });

    importClub()->assertFailed()->run();
    importClub(['--replace' => true])->assertSuccessful()->run();

    expect(Tenant::query()->where('slug', 'sg-musterdorf')->count())->toBe(1)
        ->and(importedClub()->rehearsal_email)->toBeNull();

    app(TenantManager::class)->runFor(importedClub(), function () {
        expect(Member::query()->pluck('surname')->all())->toBe(['Größwang'])
            ->and(Storage::disk('local')->exists('probe.txt'))->toBeFalse();
    });

    importClub(['--replace' => true])->assertFailed()->run();
    importClub(['slug' => 'altes-system', '--replace' => true])->assertFailed()->run();
});

it('changes nothing with a wrong password', function () {
    importClub(['--password' => 'falsch'])
        ->expectsOutputToContain('Das Passwort ist falsch')
        ->assertFailed()
        ->run();

    expect(Tenant::query()->where('slug', 'sg-musterdorf')->exists())->toBeFalse();
});

it('keeps the club locked when a table does not match the original', function () {
    $zip = new ZipArchive;
    $zip->open($this->archive);
    $zip->setPassword(ARCHIVE_PASSWORD);
    $manifest = json_decode($zip->getFromName('manifest.json'), true);
    $manifest['tables']['tb_members']['rows']++;
    $zip->addFromString('manifest.json', json_encode($manifest));
    $zip->close();

    importClub()->expectsOutputToContain('stimmt nach der Übernahme nicht')->assertFailed()->run();

    expect(importedClub()->status)->toBe(TenantStatus::Suspended);

    // Lässt sich danach wiederholen.
    expect(importedClub()->rehearsal_email)->not->toBeNull();
});

it('uses the own domain of the club in links', function () {
    $club = Tenant::query()->where('slug', 'altes-system')->sole();
    TenantDomain::query()->create(['tenant_id' => $club->id, 'domain' => 'www.musterdorf.test', 'purpose' => 'homepage']);

    expect($club->fresh()->url())->toBe('http://altes-system.vemat.test');

    TenantDomain::query()->create(['tenant_id' => $club->id, 'domain' => 'vema.musterdorf.test', 'purpose' => 'app']);

    expect($club->fresh()->url())->toBe('http://vema.musterdorf.test');
});
