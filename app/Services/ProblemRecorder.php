<?php

namespace App\Services;

use App\Enums\ClubProblemHint;
use App\Enums\ProblemKind;
use App\Exceptions\MailQuotaExceededException;
use App\Models\PlatformProblem;
use App\Models\Setting;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Str;
use Symfony\Component\Console\Exception\ExceptionInterface as ConsoleException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

/**
 * Hält Probleme im Plattform-Betrieb für den Plattform-Admin fest. Quelle ist
 * das Protokoll: Dort landen alle gemeldeten Ausnahmen und die Warnungen der
 * einzelnen Dienste (erkennbar am Eintrag „error“).
 *
 * Darf selbst nie einen Fehler auslösen und im Modus "single" nichts tun.
 */
class ProblemRecorder
{
    private bool $recording = false;

    private ?string $task = null;

    private int $recorded = 0;

    private ?string $lastException = null;

    public function __construct(private TenantManager $tenantManager) {}

    public function fromLog(MessageLogged $event): void
    {
        if (! in_array($event->level, ['warning', 'error', 'critical', 'alert', 'emergency'], true)) {
            return;
        }

        $exception = $event->context['exception'] ?? null;

        if ($exception instanceof Throwable) {
            $this->exception($exception);

            return;
        }

        $error = $event->context['error'] ?? null;

        if (is_string($error) && $error !== '' && ! $this->isRejectedRecipient($error)) {
            $this->record(
                Str::contains($event->message, ['mail', 'rundschreiben', 'vorschreibung', 'versendet', 'gesendet', 'vorabinformation'], true) ? ProblemKind::Mail : ProblemKind::Other,
                rtrim($event->message, '.'),
                $error,
                Str::contains($event->message, 'Mailserver des Vereins') ? ClubProblemHint::MailAccount
                    : (Str::contains($event->message, 'Gesendet-Ordner') ? ClubProblemHint::ImapAccount : null),
            );
        }
    }

    /**
     * Die Ausnahme hat zu einer Fehlerseite geführt.
     */
    public function errorPage(Throwable $exception, Request $request): void
    {
        $this->record(
            ProblemKind::Page,
            'Fehlerseite bei „'.$this->place($request).'“',
            $this->describe($exception),
            fingerprint: $this->exceptionKey($exception),
            countsAgain: $this->lastException !== $this->exceptionKey($exception),
        );
    }

    /**
     * Führt eine automatische Aufgabe aus. Endet sie erfolglos, ohne selbst eine
     * Ausnahme gemeldet zu haben, wird der Grund aus ihrer Ausgabe festgehalten.
     *
     * @param  callable(): int  $run
     * @param  callable(): string  $output
     */
    public function duringTask(string $command, callable $run, callable $output): int
    {
        $this->task = $command;
        $recordedBefore = $this->recorded;

        try {
            $exitCode = $run();

            if ($exitCode !== 0 && $this->recorded === $recordedBefore) {
                $this->record(ProblemKind::Task, $this->taskTitle(), $this->lastLine($output()) ?: 'Ohne Meldung beendet (Code '.$exitCode.').', $this->taskHint());
            }

            return $exitCode;
        } finally {
            $this->task = null;
        }
    }

    private function exception(Throwable $exception): void
    {
        $message = $exception->getMessage();

        if ($exception instanceof MailQuotaExceededException
            || $exception instanceof ConsoleException
            || $this->isRejectedRecipient($message)
            // Steht schon mit dem eigentlichen Grund je Verein da.
            || (Str::startsWith($message, 'Scheduled command') && Str::contains($message, 'tenants:run'))) {
            return;
        }

        $isMail = $exception instanceof TransportExceptionInterface;
        $this->lastException = $this->exceptionKey($exception);

        [$kind, $title] = match (true) {
            $this->task !== null || app()->runningInConsole() && ! app()->runningUnitTests() => [ProblemKind::Task, $this->taskTitle()],
            $isMail => [ProblemKind::Mail, 'E-Mail konnte nicht versendet werden'],
            default => [ProblemKind::Other, 'Fehler im Hintergrund'],
        };

        $this->record(
            $kind,
            $title,
            $this->describe($exception),
            $isMail && Str::contains($message, ['authenticat', 'Connection could not be established'], true) ? ClubProblemHint::MailAccount : $this->taskHint(),
            $this->exceptionKey($exception),
        );
    }

    /**
     * @param  bool  $countsAgain  false = dieselbe Ausnahme wurde gerade eben schon gezählt
     */
    private function record(ProblemKind $kind, string $title, string $details, ?ClubProblemHint $hint = null, ?string $fingerprint = null, bool $countsAgain = true): void
    {
        if ($this->recording || ! $this->tenantManager->isMultiTenant()) {
            return;
        }

        $this->recording = true;

        try {
            $tenantId = $this->tenantManager->current()?->getKey();
            $details = Str::limit($this->withoutPersonalData($details), 2000);
            $fingerprint = sha1($tenantId.'|'.($fingerprint ?? $title.'|'.preg_replace('/[0-9a-f]*\d[0-9a-f]*/i', '#', $details)));

            $problem = PlatformProblem::query()->firstOrNew(['fingerprint' => $fingerprint]);
            $isOpen = $problem->exists && $problem->resolved_at === null;

            // Eine Fehlerseite bleibt eine, auch wenn die Ausnahme zuerst nur gemeldet wird.
            if (! ($isOpen && $problem->kind === ProblemKind::Page && $kind !== ProblemKind::Page)) {
                $problem->fill(['kind' => $kind, 'title' => Str::limit($title, 250)]);
            }

            $problem->fill([
                'tenant_id' => $tenantId,
                'details' => $details,
                'club_hint' => $this->applicableHint($hint) ?? ($isOpen ? $problem->club_hint : null),
                'occurrences' => match (true) {
                    ! $isOpen => 1,
                    $countsAgain => $problem->occurrences + 1,
                    default => $problem->occurrences,
                },
                'first_seen_at' => $isOpen ? $problem->first_seen_at : now(),
                'last_seen_at' => now(),
                'resolved_at' => null,
            ])->save();

            $this->recorded++;
        } catch (Throwable) {
            // Das Problem steht weiterhin im Protokoll am Server.
        } finally {
            $this->recording = false;
        }
    }

    /**
     * Nur was der Verein selbst eingerichtet hat, kann er auch beheben.
     */
    private function applicableHint(?ClubProblemHint $hint): ?ClubProblemHint
    {
        if ($hint === null || $this->tenantManager->current() === null) {
            return null;
        }

        return match ($hint) {
            ClubProblemHint::MailAccount => Setting::current()->hasOwnSmtpAccount() ? $hint : null,
            ClubProblemHint::ImapAccount => Setting::current()->hasOwnImapAccount() ? $hint : null,
            ClubProblemHint::BirthdayRecipients => app(BirthdayRecipientService::class)->resolveEmails()->isEmpty() ? $hint : null,
            ClubProblemHint::MailPosts => $hint,
        };
    }

    private function taskHint(): ?ClubProblemHint
    {
        return match (true) {
            $this->task === null => null,
            Str::startsWith($this->task, 'birthdays:') => ClubProblemHint::BirthdayRecipients,
            Str::startsWith($this->task, 'homepage:fetch-mail-posts') => ClubProblemHint::MailPosts,
            default => null,
        };
    }

    private function taskTitle(): string
    {
        $command = $this->task ?? implode(' ', array_slice($_SERVER['argv'] ?? [], 1, 2));

        return match (Str::before($command, ' ')) {
            'birthdays:send-reminders' => 'Geburtstags-Erinnerung nicht verschickt',
            'birthdays:send-monthly-list' => 'Geburtstagsliste nicht verschickt',
            'duty:send-reminders' => 'Dienst-Erinnerungen nicht vollständig verschickt',
            'inventory:send-reminders' => 'Material-Erinnerung nicht verschickt',
            'events:sync-external' => 'Externe Kalender nicht abgeglichen',
            'homepage:fetch-mail-posts' => 'Homepage-Beiträge per E-Mail nicht abgerufen',
            'demo:reset' => 'Testmodus nicht zurückgesetzt',
            default => 'Aufgabe fehlgeschlagen: '.$command,
        };
    }

    /**
     * Seite oder Livewire-Aktion. Nur der Aufbau der Adresse, nicht ihr Inhalt —
     * darin stehen Anmelde-Links und Kennungen.
     */
    private function place(Request $request): string
    {
        $component = $request->input('components.0');
        $snapshot = is_array($component) ? json_decode((string) ($component['snapshot'] ?? ''), true) : null;

        if (is_array($snapshot) && isset($snapshot['memo']['name'])) {
            $method = $component['calls'][0]['method'] ?? null;

            return $snapshot['memo']['name'].(is_string($method) ? ' → '.$method : '');
        }

        return $request->method().' /'.ltrim($request->route()?->uri() ?? '', '/');
    }

    private function exceptionKey(Throwable $exception): string
    {
        return $exception::class.'|'.$exception->getFile().'|'.$exception->getLine();
    }

    private function describe(Throwable $exception): string
    {
        // Die Meldung einer Abfrage enthält alle Werte, also auch Mitgliederdaten.
        $message = $exception instanceof QueryException
            ? ($exception->getPrevious()?->getMessage() ?? 'Datenbankfehler')
            : $exception->getMessage();

        return class_basename($exception).': '.($message ?: 'ohne Meldung')
            ."\n".Str::after($exception->getFile(), base_path().DIRECTORY_SEPARATOR).':'.$exception->getLine();
    }

    private function withoutPersonalData(string $text): string
    {
        return (string) preg_replace(
            ['/[^\s<>"\'(),;:]+@[^\s<>"\'(),;:]+/u', "/(entry|value:?) '[^']*'/i", '/\b(token|signature|password|key)=[^\s&"\']+/i'],
            ['[E-Mail-Adresse]', "$1 '…'", '$1=…'],
            $text
        );
    }

    /**
     * Abgelehnte Empfänger sieht der Verein beim Versand selbst.
     */
    private function isRejectedRecipient(string $message): bool
    {
        return Str::contains($message, 'does not comply with addr-spec')
            || (preg_match('/got code "55[0-4]"/', $message) === 1
                && preg_match('/recipient|user unknown|unknown user|no such user|mailbox|does not exist/i', $message) === 1);
    }

    private function lastLine(string $output): string
    {
        $lines = array_filter(array_map(trim(...), explode("\n", $output)));

        return (string) end($lines);
    }
}
