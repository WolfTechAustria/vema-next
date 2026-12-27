<?php

namespace App\Mail\Central;

use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Löschung eines Vereins: beantragt, zurückgenommen oder abgeschlossen.
 * Ohne SerializesModels, weil der Verein zuletzt nicht mehr existiert.
 */
class TenantDeletionMail extends Mailable
{
    use Queueable;

    public const REQUESTED = 'requested';

    public const RESTORED = 'restored';

    public const COMPLETED = 'completed';

    public function __construct(
        public Tenant $tenant,
        public string $step,
        public ?string $restoreUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->headline().' — '.$this->tenant->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.central.tenant-deletion',
            with: ['headline' => $this->headline()],
        );
    }

    private function headline(): string
    {
        return match ($this->step) {
            self::REQUESTED => 'Euer Verein wird gelöscht',
            self::RESTORED => 'Euer Verein ist wiederhergestellt',
            default => 'Euer Verein wurde gelöscht',
        };
    }
}
