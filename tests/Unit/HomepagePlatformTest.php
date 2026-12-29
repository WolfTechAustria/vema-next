<?php

use App\Enums\Plan;
use App\Models\HomepageSetting;
use App\Services\HomepageHosts;
use App\Services\TenantManager;
use Tests\TestCase;

/*
 * Ohne RefreshDatabase: Modus "multi" mit eigenen SQLite-Dateien (siehe TenancyTest).
 */
uses(TestCase::class);

describe('platform', function () {
    beforeEach(function () {
        bootMultiTenancyForTests();

        $this->tenant = createTenantWithDatabase('mv-test', 'MV Test', ['plan' => Plan::Verein]);
        $this->tenant->domains()->create(['domain' => 'www.mv-test.at', 'purpose' => HomepageHosts::PURPOSE]);

        app(TenantManager::class)->runFor($this->tenant, function () {
            HomepageSetting::current()->update(['enabled' => true, 'hero_title' => 'Willkommen beim MV Test']);
        });
    });

    afterEach(function () {
        shutdownMultiTenancyForTests();
    });

    it('serves the homepage on a homepage domain of the club', function () {
        $this->get('http://www.mv-test.at/')
            ->assertOk()
            ->assertSee('Willkommen beim MV Test');

        $this->get('http://www.mv-test.at/login')->assertNotFound();
    });

    it('keeps the club app on its subdomain', function () {
        $this->get('http://mv-test.vemat.test/login')->assertOk();
        $this->get('http://mv-test.vemat.test/site')->assertOk()->assertSee('Willkommen beim MV Test');
    });

    it('hides the homepage outside the package', function () {
        $this->tenant->update(['plan' => Plan::Starter, 'trial_ends_at' => null]);

        $this->get('http://www.mv-test.at/')->assertNotFound();
    });
});

describe('forwarded club domains', function () {
    beforeEach(function () {
        bootMultiTenancyForTests();

        $this->tenant = createTenantWithDatabase('mv-proxy', 'MV Weitergereicht', ['plan' => Plan::VereinPlus]);
        $this->tenant->domains()->createMany([
            ['domain' => 'vema.mv-proxy.at', 'purpose' => 'app'],
            ['domain' => 'mv-proxy.at', 'purpose' => HomepageHosts::PURPOSE],
            ['domain' => 'www.mv-proxy.at', 'purpose' => HomepageHosts::PURPOSE],
        ]);

        app(TenantManager::class)->runFor($this->tenant, function () {
            HomepageSetting::current()->update(['enabled' => true, 'hero_title' => 'Willkommen beim MV Weitergereicht']);
        });

        config(['trustedproxy.proxies' => '203.0.113.5,127.0.0.1']);

        $this->forwarded = fn (string $host, string $path, string $proxy = '203.0.113.5') => $this
            ->withServerVariables(['REMOTE_ADDR' => $proxy])
            ->withHeaders(['X-Forwarded-Host' => $host, 'X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '198.51.100.7'])
            ->get('http://mv-proxy.vemat.test'.$path);
    });

    afterEach(function () {
        shutdownMultiTenancyForTests();
    });

    it('serves app and homepage under the original domain', function () {
        ($this->forwarded)('mv-proxy.at', '/')->assertOk()->assertSee('Willkommen beim MV Weitergereicht');
        ($this->forwarded)('mv-proxy.at', '/login')->assertNotFound();
        ($this->forwarded)('www.mv-proxy.at', '/')->assertRedirect('https://mv-proxy.at/');

        ($this->forwarded)('vema.mv-proxy.at', '/dashboard')->assertRedirect('https://vema.mv-proxy.at/login');
        expect(request()->ip())->toBe('198.51.100.7');
    });

    it('ignores the forwarded domain and address from other servers', function () {
        ($this->forwarded)('vema.mv-proxy.at', '/dashboard', '192.0.2.9')->assertRedirect('http://mv-proxy.vemat.test/login');
        expect(request()->ip())->toBe('192.0.2.9');
    });

    it('trusts nobody without configuration', function () {
        config(['trustedproxy.proxies' => null]);

        ($this->forwarded)('mv-proxy.at', '/dashboard')->assertRedirect('http://mv-proxy.vemat.test/login');
    });
});

describe('domain command', function () {
    beforeEach(function () {
        bootMultiTenancyForTests();

        $this->tenant = createTenantWithDatabase('mv-cmd', 'MV Kommando', ['plan' => Plan::Verein]);
    });

    afterEach(function () {
        shutdownMultiTenancyForTests();
    });

    it('assigns and removes a homepage domain', function () {
        $this->artisan('tenants:domain', ['slug' => 'mv-cmd', 'domain' => 'www.mv-cmd.at', '--homepage' => true])->assertSuccessful();

        expect($this->tenant->domains()->sole()->only(['domain', 'purpose']))->toBe(['domain' => 'www.mv-cmd.at', 'purpose' => 'homepage'])
            ->and(app(HomepageHosts::class)->matches('www.mv-cmd.at'))->toBeTrue();

        $this->artisan('tenants:domain', ['slug' => 'mv-cmd', 'domain' => 'www.mv-cmd.at', '--remove' => true])->assertSuccessful();

        expect($this->tenant->domains()->count())->toBe(0)
            ->and(app(HomepageHosts::class)->matches('www.mv-cmd.at'))->toBeFalse();
    });
});
