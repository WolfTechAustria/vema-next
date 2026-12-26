<?php

use App\Enums\BillingInterval;
use App\Enums\Plan;
use App\Services\Billing\StripeGateway;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

/*
 * Aufrufe an Stripe gegen einen nachgebauten HTTP-Client: angelegte Objekte
 * werden gemerkt und in den Listen wieder ausgegeben.
 */
uses(TestCase::class);

beforeEach(function () {
    bootMultiTenancyForTests();
    config(['cashier.secret' => 'sk_test_dummy']);

    $this->http = new class implements ClientInterface
    {
        /** @var list<array{method: string, path: string, params: array<string, mixed>}> */
        public array $writes = [];

        /** @var array<string, list<array<string, mixed>>> */
        public array $objects = [];

        public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
        {
            $path = parse_url($absUrl, PHP_URL_PATH);

            if ($method === 'get') {
                foreach ($this->objects[dirname($path)] ?? [] as $object) {
                    if ($object['id'] === basename($path)) {
                        return [json_encode($object), 200, []];
                    }
                }

                $items = $this->objects[$path] ?? [];

                if (isset($params['lookup_keys'])) {
                    $items = array_values(array_filter($items, fn ($item) => in_array($item['lookup_key'], $params['lookup_keys'], true)));
                }

                return [json_encode(['object' => 'list', 'data' => $items, 'has_more' => false, 'url' => $path]), 200, []];
            }

            $this->writes[] = compact('method', 'path', 'params');

            $object = [
                'object' => match (basename($path)) {
                    'products' => 'product',
                    'prices' => 'price',
                    'tax_rates' => 'tax_rate',
                    'customers' => 'customer',
                    'sessions' => 'checkout.session',
                    default => 'billing_portal.configuration',
                },
                'id' => str_replace('/', '_', trim($path, '/')).'_'.count($this->writes),
                'url' => 'https://stripe.test/'.count($this->writes),
            ] + $params;
            $this->objects[$path][] = $object;

            return [json_encode($object), 200, []];
        }

        /**
         * @return list<array<string, mixed>>
         */
        public function sent(string $path): array
        {
            return array_values(array_map(fn ($write) => $write['params'], array_filter($this->writes, fn ($write) => $write['path'] === $path)));
        }
    };

    ApiRequestor::setHttpClient($this->http);
});

afterEach(function () {
    ApiRequestor::setHttpClient(null);
    shutdownMultiTenancyForTests();
});

it('creates plans, prices, tax rate and portal only once', function () {
    $this->artisan('billing:setup')->assertSuccessful();

    expect($this->http->sent('/v1/products'))->toHaveCount(3)
        ->and(array_column($this->http->sent('/v1/prices'), 'unit_amount', 'lookup_key'))->toBe([
            'vema_basis_monthly' => 600,
            'vema_basis_yearly' => 6000,
            'vema_verein_monthly' => 1100,
            'vema_verein_yearly' => 10800,
            'vema_verein_plus_monthly' => 2300,
            'vema_verein_plus_yearly' => 22800,
        ])
        ->and($this->http->sent('/v1/tax_rates')[0])->toMatchArray(['percentage' => 20, 'inclusive' => 'false']);

    $this->http->writes = [];
    $this->artisan('billing:setup')->assertSuccessful();

    // Nur die Einstellungen des vorhandenen Portals werden aufgefrischt.
    expect($this->http->writes)->toHaveCount(1)
        ->and($this->http->writes[0]['path'])->toStartWith('/v1/billing_portal/configurations/');
});

it('opens the payment page with tax, both payment methods and a later first payment', function () {
    $stripe = app(StripeGateway::class);
    $stripe->setup();
    $tenant = createTenantWithDatabase('verein-a', 'Verein A', ['contact_email' => 'kassier@verein-a.test']);
    $firstPayment = now()->addDays(20);

    $url = $stripe->checkoutUrl($tenant, Plan::Verein, BillingInterval::Yearly, $firstPayment, 'https://a.test/ok', 'https://a.test/no');

    $session = $this->http->sent('/v1/checkout/sessions')[0];
    $price = collect($this->http->objects['/v1/prices'])->firstWhere('lookup_key', 'vema_verein_yearly');

    expect($url)->toStartWith('https://stripe.test/')
        ->and($this->http->sent('/v1/customers')[0])->toMatchArray(['name' => 'Verein A', 'email' => 'kassier@verein-a.test'])
        ->and($tenant->fresh()->stripe_id)->not->toBeNull()
        ->and($session['customer'])->toBe($tenant->fresh()->stripe_id)
        ->and($session['line_items'][0]['price'])->toBe($price['id'])
        ->and($session['payment_method_types'])->toBe(['card', 'sepa_debit'])
        ->and($session['subscription_data']['default_tax_rates'])->toBe([$this->http->objects['/v1/tax_rates'][0]['id']])
        ->and($session['subscription_data']['trial_end'])->toBe($firstPayment->getTimestamp())
        ->and($session['success_url'])->toBe('https://a.test/ok');
});

it('recognizes a payment that is still being processed', function (string $status, bool $isPending) {
    $this->http->objects['/v1/invoices'] = [['id' => 'in_1', 'object' => 'invoice']];
    $this->http->objects['/v1/invoice_payments'] = [[
        'id' => 'inpay_1',
        'object' => 'invoice_payment',
        'payment' => ['type' => 'payment_intent', 'payment_intent' => ['id' => 'pi_1', 'object' => 'payment_intent', 'status' => $status]],
    ]];

    expect(app(StripeGateway::class)->hasPendingPayment('sub_a'))->toBe($isPending);
})->with([
    'on its way' => ['processing', true],
    'failed' => ['requires_payment_method', false],
]);

it('explains what to do when the prices are missing', function () {
    $tenant = createTenantWithDatabase('verein-a', 'Verein A', ['stripe_id' => 'cus_a']);

    app(StripeGateway::class)->portalUrl($tenant, 'https://a.test');
})->throws(RuntimeException::class, 'billing:setup');
