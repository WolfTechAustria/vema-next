<?php

namespace App\Mail\Central;

use App\Models\BillingPayment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Alle Daten einer bezahlten Buchung an den Betreiber, der die Rechnung schreibt.
 */
class BillingPaymentMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public BillingPayment $payment) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[VEMA-Plattform] Rechnung schreiben: '.$this->payment->club_name.', '.BillingPayment::euro($this->payment->gross_cents),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.central.billing-payment',
        );
    }
}
