<?php

use App\Enums\BillingInterval;
use App\Enums\Plan;
use App\Enums\TenantStatus;
use App\Http\Controllers\Auth\SupportLoginController;
use App\Livewire\Admin\Settings\Billing;
use App\Mail\Central\BillingPaymentMail;
use App\Mail\Central\PlatformNotificationMail;
use App\Mail\Central\TenantPaymentMail;
use App\Mail\Central\TenantReminderMail;
use App\Models\BillingPayment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Billing\PlanBilling;
use App\Services\Billing\StripeGateway;
use App\Services\DemoMode;
use App\Services\TenantDeleter;
use App\Services\TenantManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Mockery\MockInterface;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/*
 * Bezahlung der Pakete (Modus "multi"). Stripe wird nie aufgerufen: Der
 * Gateway ist ersetzt, die Meldungen sind echt signiert.
 */
uses(TestCase::class);

beforeEach(function () {
    bootMultiTenancyForTests();

    config([
        'cashier.secret' => 'sk_test_dummy',
        'cashier.webhook.secret' => 'whsec_dummy',
        'billing.notification_email' => 'betreiber@vemat.test',
    ]);

    Mail::fake();

    $this->travelTo('2027-01-10 10:00:00');

    $this->stripe = $this->mock(StripeGateway::class);
    $this->club = createTenantWithDatabase('verein-a', 'Verein A', [
        'stripe_id' => 'cus_a',
        'license_valid_until' => null,
        'contact_email' => 'kassier@verein-a.test',
    ]);
});

afterEach(function () {
    app(TenantManager::class)->restore();
    shutdownMultiTenancyForTests();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function stripeSubscription(string $plan = 'verein', string $status = 'active', array $overrides = [], string $interval = 'yearly'): array
{
    return array_merge([
        'id' => 'sub_a',
        'customer' => 'cus_a',
        'status' => $status,
        'trial_end' => null,
        'ended_at' => null,
        'cancel_at' => null,
        'cancel_at_period_end' => false,
        'items' => ['data' => [[
            'id' => 'si_a',
            'quantity' => 1,
            'current_period_end' => now()->addYear()->getTimestamp(),
            'price' => ['id' => 'price_'.$plan, 'product' => 'prod_'.$plan, 'metadata' => ['vema_plan' => $plan, 'vema_interval' => $interval]],
        ]]],
    ], $overrides);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function stripeInvoice(string $status = 'paid', array $overrides = []): array
{
    return array_merge([
        'id' => 'in_1',
        'customer' => 'cus_a',
        'status' => $status,
        'number' => 'VEMA-0001',
        'total' => 12960,
        'total_excluding_tax' => 10800,
        'amount_paid' => 12960,
        'customer_name' => 'Verein A (Kassier)',
        'customer_email' => 'kassier@verein-a.test',
        'customer_address' => ['line1' => 'Dorfstraße 1', 'line2' => null, 'postal_code' => '6300', 'city' => 'Angerberg', 'country' => 'AT'],
        'customer_tax_ids' => [['type' => 'eu_vat', 'value' => 'ATU12345678']],
        'status_transitions' => ['paid_at' => now()->getTimestamp()],
        'parent' => ['subscription_details' => ['subscription' => 'sub_a']],
        'lines' => ['data' => [[
            'description' => '1 × VEMA Verein',
            'amount' => 10800,
            'period' => ['start' => now()->getTimestamp(), 'end' => now()->addYear()->getTimestamp()],
        ]]],
    ], $overrides);
}

/**
 * Meldung wie von Stripe, mit gültiger Signatur.
 *
 * @param  array<string, mixed>  $object
 */
function stripeWebhook(string $type, array $object, ?string $eventId = null, string $secret = 'whsec_dummy'): TestResponse
{
    $payload = json_encode([
        'id' => $eventId ?? 'evt_'.uniqid(),
        'object' => 'event',
        'type' => $type,
        'data' => ['object' => $object],
    ]);
    // Die Signaturprüfung von Stripe nutzt die echte Uhr.
    $timestamp = time();
    $signature = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

    return test()->call('POST', 'http://app.vemat.test/stripe/webhook', server: [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
    ], content: $payload);
}

/**
 * Stand bei Stripe festlegen und melden.
 *
 * @param  array<string, mixed>  $subscription
 */
function subscriptionChanged(array $subscription): void
{
    test()->stripe->shouldReceive('subscription')->with($subscription['id'])->andReturn($subscription)->byDefault();

    stripeWebhook('customer.subscription.updated', ['id' => $subscription['id']])->assertNoContent();
}

/**
 * Das Abo endet in diesem Augenblick, etwa durch den Betreiber in Stripe.
 */
function endSubscriptionNow(): void
{
    test()->stripe->shouldReceive('subscription')->with('sub_a')->andReturn(stripeSubscription(status: 'canceled', overrides: ['ended_at' => now()->getTimestamp()]))->byDefault();

    stripeWebhook('customer.subscription.deleted', ['id' => 'sub_a'])->assertNoContent();
}

function failPayment(): void
{
    test()->stripe->shouldReceive('subscription')->with('sub_a')->andReturn(stripeSubscription(status: 'past_due'))->byDefault();
    test()->stripe->shouldReceive('invoice')->with('in_1')->andReturn(stripeInvoice('open'))->byDefault();

    stripeWebhook('invoice.payment_failed', ['id' => 'in_1'])->assertNoContent();
}

/**
 * Betreffe der Hinweise an den Betreiber in der Reihenfolge des Versands.
 *
 * @return list<string>
 */
function platformNotifications(): array
{
    return Mail::sent(PlatformNotificationMail::class)->map(fn (PlatformNotificationMail $mail) => $mail->event)->values()->all();
}

/**
 * Als Admin im Verein anmelden und die Buchungsseite testen.
 */
function billingPage(Tenant $tenant, string $role = 'admin')
{
    app(TenantManager::class)->apply($tenant);

    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate($role, 'web'));

    return Livewire::actingAs($user)->test(Billing::class);
}

describe('webhook', function () {
    it('rejects a wrong signature', function () {
        stripeWebhook('customer.subscription.updated', ['id' => 'sub_a'], secret: 'whsec_falsch')->assertForbidden();

        $this->stripe->shouldNotHaveReceived('subscription');
    });

    it('rejects everything while no secret is configured', function () {
        config(['cashier.webhook.secret' => null]);

        stripeWebhook('customer.subscription.updated', ['id' => 'sub_a'], secret: '')->assertForbidden();
    });

    it('is not reachable on the host of a club', function () {
        $this->post('http://verein-a.vemat.test/stripe/webhook')->assertNotFound();
    });

    it('processes a repeated event only once', function () {
        $this->stripe->shouldReceive('subscription')->once()->andReturn(stripeSubscription());

        stripeWebhook('customer.subscription.created', ['id' => 'sub_a'], 'evt_1')->assertNoContent();
        stripeWebhook('customer.subscription.created', ['id' => 'sub_a'], 'evt_1')->assertNoContent();
    });

    it('can be delivered again after an error', function () {
        $this->stripe->shouldReceive('subscription')->once()->andThrow(new RuntimeException('Stripe nicht erreichbar'));
        stripeWebhook('customer.subscription.created', ['id' => 'sub_a'], 'evt_1')->assertServerError();

        $this->stripe->shouldReceive('subscription')->once()->andReturn(stripeSubscription());
        stripeWebhook('customer.subscription.created', ['id' => 'sub_a'], 'evt_1')->assertNoContent();

        expect($this->club->fresh()->plan)->toBe(Plan::Verein);
    });
});

describe('plan', function () {
    it('activates the booked plan and removes an old license date', function () {
        $this->club->update(['license_valid_until' => now()->subDay()]);
        $other = createTenantWithDatabase('verein-b', 'Verein B', ['stripe_id' => 'cus_b']);

        subscriptionChanged(stripeSubscription('verein_plus', interval: 'monthly'));

        $club = $this->club->fresh();

        expect($club->plan)->toBe(Plan::VereinPlus)
            ->and($club->isAccessible())->toBeTrue()
            ->and($club->liveSubscription()->billing_interval)->toBe(BillingInterval::Monthly)
            ->and($other->fresh()->plan)->toBe(Plan::Starter);
    });

    it('keeps the trial running after booking', function () {
        $this->club->update(['trial_ends_at' => now()->addDays(20)]);

        subscriptionChanged(stripeSubscription('basis', 'trialing', ['trial_end' => now()->addDays(20)->getTimestamp()]));

        expect($this->club->fresh())
            ->plan->toBe(Plan::Basis)
            ->isOnTrial()->toBeTrue()
            ->effectivePlan()->toBe(Plan::VereinPlus);
    });

    it('does not activate anything before the first payment is set up', function () {
        subscriptionChanged(stripeSubscription(status: 'incomplete'));

        expect($this->club->fresh()->plan)->toBe(Plan::Starter);
    });

    it('follows a plan change', function () {
        subscriptionChanged(stripeSubscription('verein'));
        $this->stripe->shouldReceive('subscription')->andReturn(stripeSubscription('basis'));
        stripeWebhook('customer.subscription.updated', ['id' => 'sub_a']);

        expect($this->club->fresh()->plan)->toBe(Plan::Basis)
            ->and($this->club->subscriptions()->count())->toBe(1);
    });

    it('keeps the plan of a canceled subscription until the paid period ends', function () {
        subscriptionChanged(stripeSubscription(overrides: ['cancel_at_period_end' => true]));

        expect($this->club->fresh()->plan)->toBe(Plan::Verein)
            ->and($this->club->liveSubscription()->ends_at->isSameDay(now()->addYear()))->toBeTrue();

        $this->travel(1)->years();
        $this->stripe->shouldReceive('subscription')->andReturn(stripeSubscription(status: 'canceled', overrides: ['ended_at' => now()->getTimestamp()]));
        stripeWebhook('customer.subscription.deleted', ['id' => 'sub_a']);

        expect($this->club->fresh()->plan)->toBe(Plan::Starter)
            ->and(platformNotifications())->not->toContain('Paket sofort beendet');
        Mail::assertNotSent(TenantPaymentMail::class);
    });

    it('tells the club and the platform when a subscription ends before its term', function (array $before) {
        subscriptionChanged(stripeSubscription(overrides: $before));
        endSubscriptionNow();
        stripeWebhook('customer.subscription.deleted', ['id' => 'sub_a']);

        expect($this->club->fresh()->plan)->toBe(Plan::Starter)
            ->and(array_count_values(platformNotifications())['Paket sofort beendet'])->toBe(1);
        Mail::assertSent(TenantPaymentMail::class, 1);
        Mail::assertSent(TenantPaymentMail::class, function (TenantPaymentMail $mail) {
            $mail->assertHasTo('kassier@verein-a.test');
            $mail->assertSeeInHtml('mit sofortiger Wirkung beendet');
            $mail->assertSeeInHtml('<strong>Verein</strong>', false);
            $mail->assertSeeInHtml('Ihr arbeitet jetzt im kostenlosen Paket');
            $mail->assertDontSeeInHtml('Abbuchung nicht möglich');

            return true;
        });
    })->with([
        'running' => [[]],
        'already canceled for the end of the term' => [['cancel_at_period_end' => true]],
    ]);

    it('mentions a trial that is still running when a subscription ends early', function () {
        $this->club->update(['trial_ends_at' => now()->addDays(20)]);
        subscriptionChanged(stripeSubscription(status: 'trialing', overrides: ['trial_end' => now()->addDays(20)->getTimestamp()]));
        endSubscriptionNow();

        Mail::assertSent(TenantPaymentMail::class, function (TenantPaymentMail $mail) {
            $mail->assertSeeInHtml('30.01.2027');
            $mail->assertDontSeeInHtml('Ihr arbeitet jetzt');

            return true;
        });
    });

    it('sends no early end mails while the platform deletes a club', function () {
        subscriptionChanged(stripeSubscription());
        $this->stripe->shouldReceive('liveSubscriptions')->with('cus_a')->andReturn([stripeSubscription()]);
        $this->stripe->shouldReceive('cancelSubscription')->once()->with('sub_a')->andReturn(stripeSubscription(status: 'canceled'));

        app(PlanBilling::class)->cancelAll($this->club->fresh());
        endSubscriptionNow();

        Mail::assertNotSent(TenantPaymentMail::class);
        expect(platformNotifications())->toBe(['Paket gebucht']);
    });

    it('sends no early end mail to a club that is being deleted', function () {
        subscriptionChanged(stripeSubscription());
        $this->club->update(['status' => TenantStatus::Deleting]);
        endSubscriptionNow();

        Mail::assertNotSent(TenantPaymentMail::class);
        expect(platformNotifications())->toContain('Paket sofort beendet');
    });

    it('leaves a manually assigned plan alone when an old subscription is reported again', function () {
        $this->club->update(['plan' => Plan::Grossverein]);

        subscriptionChanged(stripeSubscription(status: 'canceled'));

        expect($this->club->fresh()->plan)->toBe(Plan::Grossverein);
    });

    it('does not change the plan for an unknown price', function () {
        $subscription = stripeSubscription();
        $subscription['items']['data'][0]['price']['metadata'] = [];

        subscriptionChanged($subscription);

        expect($this->club->fresh()->plan)->toBe(Plan::Starter);
        Mail::assertSent(PlatformNotificationMail::class, fn ($mail) => $mail->event === 'Unbekannter Preis im Abo');
    });
});

describe('platform notifications', function () {
    it('reports a booking once', function () {
        subscriptionChanged(stripeSubscription('verein'));
        subscriptionChanged(stripeSubscription('verein'));

        expect(platformNotifications())->toBe(['Paket gebucht']);
        Mail::assertSent(PlatformNotificationMail::class, function (PlatformNotificationMail $mail) {
            $mail->assertHasTo('betreiber@vemat.test');
            $mail->assertSeeInHtml('Verein, jährlich');
            $mail->assertSeeInHtml('Die Abbuchung beginnt sofort');

            return true;
        });
    });

    it('names the first payment of a booking during the trial', function () {
        subscriptionChanged(stripeSubscription('basis', 'trialing', ['trial_end' => now()->addDays(20)->getTimestamp()], 'monthly'));

        Mail::assertSent(PlatformNotificationMail::class, fn ($mail) => $mail->event === 'Paket gebucht'
            && $mail->details === 'Basis, monatlich. Die Testphase läuft noch, die erste Abbuchung erfolgt am 30.01.2027.');
    });

    it('reports a change of plan or interval', function () {
        subscriptionChanged(stripeSubscription('basis', interval: 'monthly'));
        subscriptionChanged(stripeSubscription('basis', interval: 'yearly'));
        subscriptionChanged(stripeSubscription('verein', interval: 'yearly'));

        expect(platformNotifications())->toBe(['Paket gebucht', 'Paket gewechselt', 'Paket gewechselt']);
        Mail::assertSent(PlatformNotificationMail::class, fn ($mail) => $mail->details === 'Bisher Basis, jährlich, jetzt Verein, jährlich.');
    });

    it('reports a cancellation and its withdrawal', function () {
        subscriptionChanged(stripeSubscription());
        subscriptionChanged(stripeSubscription(overrides: ['cancel_at_period_end' => true]));
        subscriptionChanged(stripeSubscription(overrides: ['cancel_at_period_end' => true]));
        subscriptionChanged(stripeSubscription());

        expect(platformNotifications())->toBe(['Paket gebucht', 'Paket gekündigt', 'Kündigung zurückgenommen']);
        Mail::assertSent(PlatformNotificationMail::class, fn ($mail) => str_contains($mail->details, 'läuft noch bis 10.01.2028'));
    });
});

describe('payments', function () {
    it('sends the invoice data once', function () {
        $this->stripe->shouldReceive('subscription')->andReturn(stripeSubscription());
        $this->stripe->shouldReceive('invoice')->andReturn(stripeInvoice());
        $this->stripe->shouldReceive('paymentMethodType')->andReturn('sepa_debit');

        stripeWebhook('invoice.paid', ['id' => 'in_1'])->assertNoContent();
        stripeWebhook('invoice.paid', ['id' => 'in_1'])->assertNoContent();

        Mail::assertSent(BillingPaymentMail::class, 1);
        Mail::assertSent(BillingPaymentMail::class, function (BillingPaymentMail $mail) {
            $mail->assertHasTo('betreiber@vemat.test');
            $mail->assertSeeInHtml('Dorfstraße 1');
            $mail->assertSeeInHtml('6300 Angerberg');
            $mail->assertSeeInHtml('ATU12345678');
            $mail->assertSeeInHtml('SEPA-Lastschrift');
            $mail->assertSeeInHtml('108,00 €');
            $mail->assertSeeInHtml('21,60 €');
            $mail->assertSeeInHtml('129,60 €');
            $mail->assertDontSeeInHtml('nicht in Österreich');

            return true;
        });

        expect(BillingPayment::sole()->emailed_at)->not->toBeNull();
    });

    it('ignores the empty invoice of the trial', function () {
        $this->stripe->shouldReceive('subscription')->andReturn(stripeSubscription(status: 'trialing'));
        $this->stripe->shouldReceive('invoice')->andReturn(stripeInvoice(overrides: ['total' => 0, 'total_excluding_tax' => 0, 'amount_paid' => 0]));

        stripeWebhook('invoice.paid', ['id' => 'in_1'])->assertNoContent();

        expect(BillingPayment::count())->toBe(0);
    });

    it('warns about an invoice address outside of Austria', function () {
        $this->stripe->shouldReceive('subscription')->andReturn(stripeSubscription());
        $this->stripe->shouldReceive('paymentMethodType')->andReturn('card');
        $this->stripe->shouldReceive('invoice')->andReturn(stripeInvoice(overrides: ['customer_address' => ['line1' => 'Weg 1', 'city' => 'Passau', 'postal_code' => '94032', 'country' => 'DE']]));

        stripeWebhook('invoice.paid', ['id' => 'in_1']);

        Mail::assertSent(BillingPaymentMail::class, function (BillingPaymentMail $mail) {
            $mail->assertSeeInHtml('nicht in Österreich');

            return true;
        });
    });

    it('starts the grace period only once and tells the club', function () {
        subscriptionChanged(stripeSubscription());
        failPayment();
        $this->travel(3)->days();
        failPayment();

        $club = $this->club->fresh();

        expect($club->plan)->toBe(Plan::Verein)
            ->and($club->paymentGraceEndsAt()->toDateString())->toBe('2027-01-24');

        Mail::assertSent(TenantPaymentMail::class, 1);
        Mail::assertSent(TenantPaymentMail::class, function (TenantPaymentMail $mail) {
            $mail->assertHasTo('kassier@verein-a.test');
            $mail->assertSeeInHtml('24.01.2027');
            $mail->assertSeeInHtml('http://verein-a.vemat.test/settings/billing');

            return true;
        });
    });

    it('ignores a late failure message for a paid invoice', function () {
        subscriptionChanged(stripeSubscription());
        $this->stripe->shouldReceive('invoice')->andReturn(stripeInvoice('paid'));

        stripeWebhook('invoice.payment_failed', ['id' => 'in_1']);

        expect($this->club->fresh()->payment_failed_at)->toBeNull();
    });

    it('ends the grace period when the payment arrives', function () {
        subscriptionChanged(stripeSubscription());
        failPayment();

        $this->stripe->shouldReceive('subscription')->andReturn(stripeSubscription());
        $this->stripe->shouldReceive('invoice')->andReturn(stripeInvoice());
        $this->stripe->shouldReceive('paymentMethodType')->andReturn('card');
        stripeWebhook('invoice.paid', ['id' => 'in_1']);

        expect($this->club->fresh())->payment_failed_at->toBeNull()->plan->toBe(Plan::Verein);
    });

    it('falls back to Starter after 14 days, not earlier', function () {
        subscriptionChanged(stripeSubscription());
        failPayment();
        $this->stripe->shouldReceive('hasPendingPayment')->with('sub_a')->andReturnFalse();
        $this->stripe->shouldReceive('cancelSubscription')->once()->with('sub_a')->andReturn(stripeSubscription(status: 'canceled'));

        $this->travel(13)->days();
        $this->artisan('tenants:enforce-payments')->assertSuccessful();
        expect($this->club->fresh()->plan)->toBe(Plan::Verein);

        $this->travel(1)->days();
        $this->artisan('tenants:enforce-payments')->assertSuccessful();

        expect($this->club->fresh())->plan->toBe(Plan::Starter)->payment_failed_at->toBeNull();
        Mail::assertSent(TenantPaymentMail::class, fn ($mail) => $mail->reason === TenantPaymentMail::ENDED);
        Mail::assertSent(TenantPaymentMail::class, 2);
    });

    it('waits for a payment that is still being processed after 14 days', function () {
        subscriptionChanged(stripeSubscription());
        failPayment();
        $this->travel(15)->days();

        $this->stripe->shouldReceive('hasPendingPayment')->with('sub_a')->andReturn(true, false);
        $this->artisan('tenants:enforce-payments')->assertSuccessful();

        $this->stripe->shouldNotHaveReceived('cancelSubscription');
        expect($this->club->fresh()->plan)->toBe(Plan::Verein);

        // Auch diese Zahlung ist gescheitert.
        $this->stripe->shouldReceive('cancelSubscription')->once()->with('sub_a')->andReturn(stripeSubscription(status: 'canceled'));
        $this->artisan('tenants:enforce-payments')->assertSuccessful();

        expect($this->club->fresh()->plan)->toBe(Plan::Starter);
    });

    it('tells the club when Stripe itself ends the subscription after a failed payment', function () {
        subscriptionChanged(stripeSubscription());
        $this->stripe->shouldReceive('invoice')->andReturn(stripeInvoice('open'));
        $this->stripe->shouldReceive('subscription')->andReturn(stripeSubscription(status: 'canceled', overrides: [
            'ended_at' => now()->getTimestamp(),
            'cancellation_details' => ['reason' => 'payment_failed'],
        ]));

        stripeWebhook('invoice.payment_failed', ['id' => 'in_1'])->assertNoContent();
        stripeWebhook('customer.subscription.deleted', ['id' => 'sub_a'])->assertNoContent();

        expect($this->club->fresh()->plan)->toBe(Plan::Starter);
        Mail::assertSent(TenantPaymentMail::class, 1);
        Mail::assertSent(TenantPaymentMail::class, fn ($mail) => $mail->reason === TenantPaymentMail::ENDED);
    });

    it('does not cancel when Stripe already has the payment', function () {
        subscriptionChanged(stripeSubscription());
        failPayment();
        $this->stripe->shouldReceive('subscription')->andReturn(stripeSubscription());
        $this->stripe->shouldNotReceive('cancelSubscription');

        $this->travel(15)->days();
        $this->artisan('tenants:enforce-payments')->assertSuccessful();

        expect($this->club->fresh())->plan->toBe(Plan::Verein)->payment_failed_at->toBeNull();
    });

    it('reports a chargeback without locking the club', function () {
        subscriptionChanged(stripeSubscription());
        $this->stripe->shouldReceive('customerIdOfCharge')->with('ch_1')->andReturn('cus_a');

        stripeWebhook('charge.dispute.created', ['id' => 'dp_1', 'charge' => 'ch_1', 'amount' => 12960])->assertNoContent();

        Mail::assertSent(PlatformNotificationMail::class, fn ($mail) => str_contains($mail->details, '129,60 €'));
        expect($this->club->fresh()->plan)->toBe(Plan::Verein);
    });
});

describe('booking page', function () {
    it('redirects to the payment page and starts paying after the trial', function () {
        $this->club->update(['trial_ends_at' => now()->addDays(20), 'requested_plan' => Plan::VereinPlus]);
        $this->stripe->shouldReceive('liveSubscriptions')->andReturn([]);
        $this->stripe->shouldReceive('checkoutUrl')->once()
            ->withArgs(fn (Tenant $tenant, Plan $plan, BillingInterval $interval, $firstPaymentAt) => $tenant->is($this->club)
                && $plan === Plan::VereinPlus
                && $interval === BillingInterval::Yearly
                && $firstPaymentAt->isSameDay(now()->addDays(20)))
            ->andReturn('https://checkout.stripe.test/1');

        billingPage($this->club->fresh())
            ->assertSee('228,00 €')
            ->assertSee('abgebucht wird erst am 30.01.2027')
            ->set('interval', 'monthly')->assertSee('23,00 €')
            ->set('interval', 'yearly')
            ->set('isAustrianClub', true)
            ->call('book')
            ->assertHasNoErrors()
            ->assertRedirect('https://checkout.stripe.test/1');
    });

    it('hides the form until the booking is confirmed', function () {
        billingPage($this->club)
            ->set('result', 'ok')
            ->assertSee('Die Bestätigung des Zahlungsanbieters ist unterwegs')
            ->assertDontSee('Weiter zur Bezahlung');
    });

    it('charges immediately when the trial ends within two days', function () {
        $this->club->update(['trial_ends_at' => now()->addDay()]);

        billingPage($this->club->fresh())->assertSee('Der erste Betrag wird sofort abgebucht.');
    });

    it('rejects plans that cannot be booked online and clubs outside of Austria', function () {
        billingPage($this->club)
            ->set('plan', 'grossverein')
            ->call('book')
            ->assertHasErrors(['plan', 'isAustrianClub']);
    });

    it('never books a second subscription', function () {
        $this->stripe->shouldReceive('liveSubscriptions')->with('cus_a')->andReturn([stripeSubscription()]);
        $this->stripe->shouldNotReceive('checkoutUrl');

        billingPage($this->club)->set('isAustrianClub', true)->call('book')->assertNoRedirect();

        expect($this->club->fresh()->plan)->toBe(Plan::Verein);
    });

    it('opens the customer portal for a running subscription', function () {
        subscriptionChanged(stripeSubscription());
        $this->stripe->shouldReceive('portalUrl')->once()->andReturn('https://billing.stripe.test/1');

        billingPage($this->club->fresh())
            ->assertSee('Nächste Abbuchung am')
            ->call('manage')
            ->assertRedirect('https://billing.stripe.test/1');
    });

    it('is blocked for other roles', function () {
        billingPage($this->club, 'kassier')->set('isAustrianClub', true)->call('book')->assertForbidden();
    });

    it('is blocked during a support login', function () {
        session()->put(SupportLoginController::SESSION_KEY, 'Support');

        billingPage($this->club)
            ->assertSee('Bei einer Support-Anmeldung')
            ->set('isAustrianClub', true)
            ->call('book')
            ->assertForbidden();
    });

    it('is blocked in test mode', function () {
        $page = billingPage($this->club);
        $this->mock(DemoMode::class, function (MockInterface $mock): void {
            $mock->shouldIgnoreMissing();
            $mock->shouldReceive('isActive')->andReturnTrue();
        });

        $page->set('isAustrianClub', true)->call('book')->assertForbidden();
    });

    it('does not exist while Stripe is not configured', function () {
        config(['cashier.secret' => null]);

        billingPage($this->club)->assertNotFound();
    });
});

it('ends the subscription before a club is deleted and keeps the payments', function () {
    subscriptionChanged(stripeSubscription());
    BillingPayment::create(['tenant_id' => $this->club->id, 'stripe_invoice_id' => 'in_1', 'club_name' => 'Verein A', 'details' => [], 'net_cents' => 1, 'tax_cents' => 0, 'gross_cents' => 1, 'paid_at' => now()]);
    $this->stripe->shouldReceive('liveSubscriptions')->andReturn([stripeSubscription()]);
    $this->stripe->shouldReceive('cancelSubscription')->once()->with('sub_a')->andReturn([]);

    app(TenantDeleter::class)->delete($this->club);

    expect(Tenant::find($this->club->id))->toBeNull()
        ->and(DB::connection('landlord')->table('subscriptions')->count())->toBe(0)
        ->and(BillingPayment::sole()->tenant_id)->toBeNull();
});

it('does not delete a club whose subscription cannot be ended', function () {
    $this->stripe->shouldReceive('liveSubscriptions')->andThrow(new RuntimeException('Stripe nicht erreichbar'));

    expect(fn () => app(TenantDeleter::class)->delete($this->club))->toThrow(RuntimeException::class)
        ->and(Tenant::find($this->club->id))->not->toBeNull()
        ->and(is_file($this->club->database))->toBeTrue();
});

it('does not remind clubs about the end of the trial when they have booked', function () {
    $this->club->update(['trial_ends_at' => now()->addDays(5)]);
    $this->artisan('tenants:send-reminders')->assertSuccessful();
    Mail::assertSent(TenantReminderMail::class, 1);

    $this->club->update(['trial_reminder' => null]);
    subscriptionChanged(stripeSubscription(status: 'trialing'));
    $this->artisan('tenants:send-reminders')->assertSuccessful();

    Mail::assertSent(TenantReminderMail::class, 1);
});

describe('renewal reminder', function () {
    beforeEach(function () {
        $this->remindedClubs = function (): int {
            $this->artisan('tenants:send-reminders')->assertSuccessful();

            return Mail::sent(TenantReminderMail::class)->count();
        };

        subscriptionChanged(stripeSubscription());
        $this->subscription = $this->club->liveSubscription();
        $this->subscription->update(['current_period_end' => now()->addDays(31)->endOfDay()]);
    });

    it('is sent once per term, 30 days before a yearly plan renews', function () {
        expect(($this->remindedClubs)())->toBe(0);

        $this->travel(1)->days();
        expect(($this->remindedClubs)())->toBe(1);

        Mail::assertSent(TenantReminderMail::class, function (TenantReminderMail $mail) {
            $mail->assertSeeInHtml($this->subscription->current_period_end->format('d.m.Y'));
            $mail->assertSeeInHtml('Paket verwalten');

            return $mail->hasTo('kassier@verein-a.test') && $mail->reminder === TenantReminderMail::RENEWAL;
        });

        $this->travel(1)->days();
        expect(($this->remindedClubs)())->toBe(1);

        $this->subscription->update(['current_period_end' => $this->subscription->current_period_end->addYear()]);
        $this->travelTo($this->subscription->current_period_end->subDays(20));
        expect(($this->remindedClubs)())->toBe(2);
    });

    it('is not sent for monthly, canceled or not yet paid plans', function (array $attributes) {
        $this->subscription->update(['current_period_end' => now()->addDays(10), ...$attributes]);

        expect(($this->remindedClubs)())->toBe(0);
    })->with([
        'monthly' => [['billing_interval' => 'monthly']],
        'canceled' => [['ends_at' => '2027-01-20 10:00:00']],
        'still on trial' => [['stripe_status' => 'trialing']],
    ]);
});
