<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Bezahlung der Pakete (nur TENANCY_MODE=multi)
    |--------------------------------------------------------------------------
    |
    | Die Stripe-Schlüssel stehen in der .env (STRIPE_SECRET,
    | STRIPE_WEBHOOK_SECRET). Ohne Schlüssel gibt es keine Online-Buchung.
    | Preise in Cent, netto; "php artisan billing:setup" legt sie in Stripe an.
    |
    */

    'prices' => [
        'basis' => ['monthly' => 600, 'yearly' => 6000],
        'verein' => ['monthly' => 1100, 'yearly' => 10800],
        'verein_plus' => ['monthly' => 2300, 'yearly' => 22800],
    ],

    'currency' => 'eur',

    'tax_percent' => 20,

    /*
     * Zahlungsarten auf der Bezahlseite. Jede muss im Stripe-Konto
     * freigeschaltet sein, sonst lehnt Stripe die Buchung ab.
     */
    'payment_methods' => array_values(array_filter(array_map('trim', explode(',', (string) env('BILLING_PAYMENT_METHODS', 'card,sepa_debit'))))),

    /*
     * Tage zwischen fehlgeschlagener Abbuchung und Rückfall auf Starter.
     */
    'grace_days' => 14,

    /*
     * Empfänger der Zahlungsdaten zum Schreiben der Rechnungen.
     */
    'notification_email' => env('BILLING_NOTIFICATION_EMAIL', env('TENANCY_PLATFORM_ADMIN_EMAIL')),

];
