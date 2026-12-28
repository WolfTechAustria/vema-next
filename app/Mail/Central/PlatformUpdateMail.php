<?php

namespace App\Mail\Central;

use App\Enums\PlatformUpdateStatus;
use App\Models\PlatformUpdate;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Ergebnis eines Updates an den Betreiber.
 */
class PlatformUpdateMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public PlatformUpdate $update) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[VEMA-Plattform] '.($this->update->status === PlatformUpdateStatus::Succeeded ? 'Update eingespielt' : 'Update fehlgeschlagen'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.central.platform-update',
            with: [
                'maintenance' => $this->maintenance(),
                // Setzt den Zugang trotz Wartungsseite und führt zur Anmeldung.
                'bypassUrl' => config('tenancy.scheme').'://'.config('tenancy.platform_host').'/'.$this->update->secret,
            ],
        );
    }

    private function maintenance(): bool
    {
        return (bool) ($this->update->details['maintenance'] ?? false);
    }
}
