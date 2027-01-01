<?php

namespace App\Mail\Central;

use App\Models\PlatformProblem;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

/**
 * Neue Fehlerseiten an den Betreiber.
 */
class PlatformProblemsMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, PlatformProblem>  $problems
     */
    public function __construct(public Collection $problems) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[VEMA-Plattform] '.($this->problems->count() === 1
                ? 'Fehlerseite bei '.($this->problems->first()->tenant->name ?? 'der Plattform')
                : $this->problems->count().' neue Fehlerseiten'),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.central.platform-problems');
    }
}
