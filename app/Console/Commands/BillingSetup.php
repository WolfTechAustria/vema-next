<?php

namespace App\Console\Commands;

use App\Services\Billing\StripeGateway;
use Illuminate\Console\Command;

class BillingSetup extends Command
{
    protected $signature = 'billing:setup';

    protected $description = 'Legt Pakete, Preise, USt.-Satz und Kundenportal in Stripe an (mehrfach ausführbar)';

    public function handle(StripeGateway $stripe): int
    {
        if (blank(config('cashier.secret'))) {
            $this->error('STRIPE_SECRET fehlt in der .env.');

            return self::FAILURE;
        }

        $this->line('Modus: '.(str_contains(config('cashier.secret'), '_live_') ? 'LIVE' : 'Test'));

        foreach ($stripe->setup() as $line) {
            $this->line('• '.$line);
        }

        $this->newLine();
        $this->info('Fertig. Jetzt in Stripe den Webhook eintragen:');
        $this->line(config('tenancy.scheme').'://'.config('tenancy.platform_host').'/stripe/webhook');
        $this->line('Ereignisse: customer.subscription.created, customer.subscription.updated, customer.subscription.deleted, invoice.paid, invoice.payment_failed, invoice.payment_action_required, charge.dispute.created');

        return self::SUCCESS;
    }
}
