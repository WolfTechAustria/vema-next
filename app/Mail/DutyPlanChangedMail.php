<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Info an einen Helfer, dessen Dienste sich durch die Anpassung des
 * Dienstplans geändert haben.
 */
class DutyPlanChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  list<string>  $added
     * @param  list<string>  $removed
     */
    public function __construct(
        public string $recipientName,
        public string $planName,
        public array $added,
        public array $removed,
        public ?string $portalUrl = null
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Dein Dienstplan wurde geändert – '.$this->planName);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.duty-plan-changed');
    }
}
