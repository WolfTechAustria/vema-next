<?php

namespace App\Enums;

/**
 * Abrechnungszeitraum eines gebuchten Pakets.
 */
enum BillingInterval: string
{
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'monatlich',
            self::Yearly => 'jährlich',
        };
    }

    /**
     * Zeitraum in der Schreibweise von Stripe.
     */
    public function stripeInterval(): string
    {
        return match ($this) {
            self::Monthly => 'month',
            self::Yearly => 'year',
        };
    }
}
