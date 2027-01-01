<?php

namespace App\Mail\Transports;

use App\Enums\ClubProblemHint;
use App\Services\ClubMailSender;
use App\Services\ClubProblems;
use Closure;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

/**
 * Versand über den eigenen Mailserver des Vereins. Ist er nicht erreichbar oder
 * das Passwort falsch, gehen Anmelde-Links, Codes und Passwort-Mails über den
 * Server der Installation — sonst käme niemand mehr hinein, um es zu ändern.
 */
class ClubTransport implements TransportInterface
{
    /**
     * @param  Closure(): TransportInterface  $fallback
     */
    public function __construct(
        private TransportInterface $club,
        private Closure $fallback,
        private ClubMailSender $sender,
    ) {}

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        try {
            $sent = $this->club->send($message, $envelope);
            app(ClubProblems::class)->resolve(ClubProblemHint::MailAccount);

            return $sent;
        } catch (TransportExceptionInterface $exception) {
            $from = $this->sender->fallbackFrom();

            if (! $message instanceof Email || $from === null) {
                throw $exception;
            }

            Log::warning('Mailserver des Vereins nicht nutzbar, Mail geht über den Server der Installation.', ['error' => $exception->getMessage()]);

            $clubAddress = $message->getFrom()[0] ?? null;
            $message = clone $message;
            $message->from(new Address($from, $clubAddress?->getName() ?? ''));

            if ($clubAddress !== null && $message->getReplyTo() === []) {
                $message->replyTo($clubAddress);
            }

            return ($this->fallback)()->send($message, Envelope::create($message));
        }
    }

    public function __toString(): string
    {
        return 'club+'.$this->club;
    }
}
