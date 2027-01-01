<?php

namespace App\Mail\Central;

use App\Enums\Plan;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Hinweis an den Verein: Abbuchung fehlgeschlagen, Abo deshalb beendet oder Abo
 * vor dem Ende der Laufzeit beendet.
 */
class TenantPaymentMail extends Mailable
{
    use Queueable, SerializesModels;

    public const FAILED = 'failed';

    public const ENDED = 'ended';

    public const ENDED_EARLY = 'ended-early';

    public function __construct(
        public Tenant $tenant,
        public string $reason,
        public ?Plan $endedPlan = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: ($this->reason === self::FAILED
                ? 'Abbuchung für VEMA fehlgeschlagen'
                : 'Euer VEMA-Paket wurde beendet').' — '.$this->tenant->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.central.tenant-payment',
        );
    }
}
