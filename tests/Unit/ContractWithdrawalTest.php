<?php

use App\Livewire\Central\Admin\Withdrawals;
use App\Livewire\Central\Withdrawal;
use App\Mail\Central\ContractWithdrawalMail;
use App\Models\ContractWithdrawal;
use App\Services\TenantManager;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/*
 * Vertrag online widerrufen (Modus "multi").
 */
uses(TestCase::class);

beforeEach(function () {
    bootMultiTenancyForTests();
    config(['tenancy.platform_admin_email' => 'betreiber@vemat.test']);
    Mail::fake();
    $this->travelTo('2027-01-10 10:15:00');
    $this->club = createTenantWithDatabase('verein-a', 'Verein A');
});

afterEach(function () {
    app(TenantManager::class)->restore();
    shutdownMultiTenancyForTests();
});

function withdrawalForm(array $overrides = [])
{
    return Livewire::test(Withdrawal::class)->set([
        'name' => 'Eva Muster',
        'email' => 'eva@example.test',
        'club' => 'verein-a.vemat.test',
        'contract' => 'Paket Verein, jährlich',
        ...$overrides,
    ]);
}

it('is reachable without login and linked on the platform pages', function () {
    $this->get('http://app.vemat.test/widerruf?verein=verein-a.vemat.test')
        ->assertOk()
        ->assertSee('verein-a.vemat.test');

    $this->get('http://app.vemat.test/login')->assertSee('Vertrag widerrufen');
});

it('records the withdrawal only after the second step and confirms it with content and time', function () {
    $form = withdrawalForm()->call('review')->assertHasNoErrors()->assertSee('Widerruf bestätigen');
    expect(ContractWithdrawal::count())->toBe(0);
    Mail::assertNothingSent();

    $form->call('confirm')->assertSee('10.01.2027, 10:15')->call('confirm');

    $withdrawal = ContractWithdrawal::sole();
    expect($withdrawal->tenant_id)->toBe($this->club->id);

    Mail::assertSent(ContractWithdrawalMail::class, 2);
    Mail::assertSent(ContractWithdrawalMail::class, fn (ContractWithdrawalMail $mail) => $mail->hasTo('betreiber@vemat.test') && $mail->forOperator);
    Mail::assertSent(ContractWithdrawalMail::class, function (ContractWithdrawalMail $mail) {
        if (! $mail->hasTo('eva@example.test')) {
            return false;
        }

        $mail->assertSeeInHtml('10.01.2027 um 10:15 Uhr');
        $mail->assertSeeInHtml('Paket Verein, jährlich');

        return ! $mail->forOperator;
    });
});

it('cannot be confirmed without the first step or with missing details', function () {
    withdrawalForm()->call('confirm');
    withdrawalForm(['email' => 'keine-adresse', 'contract' => ''])->call('review')->assertHasErrors(['email', 'contract']);

    expect(ContractWithdrawal::count())->toBe(0);
});

it('accepts a withdrawal for a club that no longer exists without saying so', function () {
    withdrawalForm(['club' => 'Gelöschter Verein'])->call('review')->call('confirm')->assertSee('Widerruf eingegangen');

    expect(ContractWithdrawal::sole()->tenant_id)->toBeNull();
});

it('keeps the withdrawal when the mail cannot be sent', function () {
    Mail::shouldReceive('forgetMailers');
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP nicht erreichbar'));

    withdrawalForm()->call('review')->call('confirm')->assertSee('konnte nicht verschickt werden');

    expect(ContractWithdrawal::count())->toBe(1);
});

it('lists withdrawals for platform admins only and marks them as processed', function () {
    withdrawalForm()->call('review')->call('confirm');

    $this->get('http://app.vemat.test/admin/widerrufe')->assertRedirect();

    Livewire::test(Withdrawals::class)
        ->assertSee('Eva Muster')
        ->assertSee('Offen')
        ->call('toggleProcessed', ContractWithdrawal::sole()->id)
        ->assertSee('Erledigt am 10.01.2027');
});
