<?php

namespace App\Mail\Central;

use App\Models\ContractWithdrawal;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Widerruf eingegangen: Bestätigung mit Inhalt und Zeitpunkt an den Absender
 * bzw. Hinweis an den Betreiber.
 */
class ContractWithdrawalMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ContractWithdrawal $withdrawal,
        public bool $forOperator = false,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->forOperator
                ? '[VEMA-Plattform] Widerruf eingegangen: '.$this->withdrawal->club
                : 'Ihr Widerruf ist eingegangen',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.central.contract-withdrawal',
        );
    }
}
