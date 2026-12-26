<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Services\Billing\PlanBilling;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

/**
 * Meldungen von Stripe. Nur mit gültiger Signatur; jede Meldung wirkt genau
 * einmal. Schlägt die Verarbeitung fehl, stellt Stripe sie später erneut zu.
 */
class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, PlanBilling $billing): Response
    {
        $secret = config('cashier.webhook.secret');

        abort_if(blank($secret), 403, 'Webhook nicht eingerichtet.');

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                $secret,
                (int) config('cashier.webhook.tolerance'),
            )->toArray();
        } catch (SignatureVerificationException|UnexpectedValueException) {
            abort(403, 'Ungültige Signatur.');
        }

        $object = $event['data']['object'];

        $handler = match ($event['type']) {
            'customer.subscription.created',
            'customer.subscription.updated',
            'customer.subscription.deleted' => fn () => $billing->syncSubscription($object['id']),
            'invoice.paid' => fn () => $billing->handlePaidInvoice($object['id']),
            'invoice.payment_failed',
            'invoice.payment_action_required' => fn () => $billing->handleFailedInvoice($object['id']),
            'charge.dispute.created' => fn () => $billing->handleDispute($object),
            default => null,
        };

        if ($handler !== null) {
            DB::connection('landlord')->transaction(function () use ($event, $handler): void {
                $isNew = DB::connection('landlord')->table('stripe_events')->insertOrIgnore([
                    'id' => $event['id'],
                    'type' => $event['type'],
                    'created_at' => now(),
                ]);

                if ($isNew === 1) {
                    $handler();
                }
            });
        }

        return response()->noContent();
    }
}
