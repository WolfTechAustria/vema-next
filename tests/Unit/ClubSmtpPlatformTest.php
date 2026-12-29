<?php

use App\Models\Setting;
use App\Rules\PublicMailHost;
use App\Services\TenantManager;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/*
 * Ohne RefreshDatabase: Modus "multi" mit eigenen SQLite-Dateien (siehe TenancyTest).
 */
uses(TestCase::class);

beforeEach(function () {
    bootMultiTenancyForTests();
});

afterEach(function () {
    shutdownMultiTenancyForTests();
});

it('never uses the mail server of one club for another', function () {
    $own = createTenantWithDatabase('mv-eigen', 'MV Eigen');
    $other = createTenantWithDatabase('mv-ohne', 'MV Ohne');
    $tenants = app(TenantManager::class);

    $tenants->runFor($own, fn () => Setting::current()->update([
        'mail_from_address' => 'obmann@eigen.at', 'smtp_host' => 'mail.eigen.at', 'smtp_username' => 'obmann@eigen.at', 'smtp_password' => 'geheim',
    ]));

    app('mail.manager');
    $mailer = fn () => [config('mail.default'), config('mail.mailers.club.smtp.host')];

    expect($tenants->runFor($own, $mailer))->toBe(['club', 'mail.eigen.at'])
        ->and($tenants->runFor($other, $mailer))->toBe(['array', null])
        ->and($mailer())->toBe(['array', null]);
});

it('accepts only mail servers on the internet', function (string $host, bool $valid) {
    expect(Validator::make(['host' => $host], ['host' => new PublicMailHost])->passes())->toBe($valid);
})->with([
    ['8.8.8.8', true],
    ['127.0.0.1', false],
    ['localhost', false],
    ['10.0.0.5', false],
    ['http://mail.example.at', false],
]);
