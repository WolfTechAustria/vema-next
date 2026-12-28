<?php

namespace App\Services;

use App\Exceptions\UpdateFailedException;
use Closure;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Process\ExecutableFinder;
use Throwable;

/**
 * Spielt den aktuellen Stand aus dem Git-Repository ein. Läuft nur auf der
 * Konsole bzw. im Scheduler. Jeder Schritt ist ein eigener Prozess, damit nach
 * dem Holen des neuen Programms auch der neue Code arbeitet.
 *
 * Schlägt etwas fehl, solange noch der alte Stand aktiv ist, geht VEMA wieder
 * online. Danach bleibt der Wartungsmodus an, damit niemand in einen
 * halbfertigen Stand hineinspeichert.
 */
class SystemUpdater
{
    /** @var Closure(string): void */
    private Closure $report;

    public function __construct(private TenantManager $tenantManager)
    {
        $this->report = fn (string $line) => null;
    }

    /**
     * @return array{installed: string, commits: list<string>, has_migrations: bool, local_changes: list<string>}
     */
    public function check(): array
    {
        $this->ensureCorrectUser();
        $this->fetch();

        $target = $this->target();
        $lines = fn (string $output): array => array_values(array_filter(array_map('trim', explode("\n", $output))));

        // Schon hier prüfen, damit ein fehlendes npm nicht erst im Update auffällt.
        $this->step('npm suchen', ['npm', '--version']);

        if (trim($this->git('PHP-Pakete vergleichen', ['diff', '--name-only', 'HEAD', $target, '--', 'composer.lock'])) !== '') {
            $this->step('Composer suchen', [...$this->composerBinary(), '--version']);
        }

        return [
            'installed' => trim($this->git('Stand lesen', ['log', '-1', '--format=%h vom %cd', '--date=format:%d.%m.%Y %H:%M'])),
            'commits' => $lines($this->git('Änderungen lesen', ['log', '--no-merges', '--format=%s', 'HEAD..'.$target])),
            'has_migrations' => $lines($this->git('Migrationen suchen', ['diff', '--name-only', 'HEAD...'.$target, '--', 'database/migrations'])) !== [],
            'local_changes' => $lines($this->git('Lokale Änderungen suchen', ['status', '--porcelain', '--untracked-files=no'])),
        ];
    }

    /**
     * @param  Closure(string): void  $report  erhält Schritte und Ausgaben
     * @param  bool  $force  alle Schritte ausführen, auch wenn der Stand schon aktuell ist
     * @return bool false, wenn es nichts einzuspielen gab
     *
     * @throws UpdateFailedException
     */
    public function install(Closure $report, bool $force = false, ?string $secret = null): bool
    {
        $this->report = $report;

        $this->ensureCorrectUser();
        $this->fetch();

        $changedFiles = explode("\n", $this->git('Änderungen lesen', ['diff', '--name-only', 'HEAD', $this->target()]));

        if (! $force && trim(implode('', $changedFiles)) === '') {
            $report('VEMA ist bereits auf dem neuesten Stand.');

            return false;
        }

        $this->artisan('Wartungsmodus einschalten', [
            'down', '--render=errors::503', '--retry=60', ...($secret ? ['--secret='.$secret] : []),
        ]);

        try {
            $this->git('Neuen Stand übernehmen', ['merge', '--ff-only', $this->target()]);
        } catch (Throwable $exception) {
            // Es ist noch alles beim Alten.
            $this->artisan('Wartungsmodus ausschalten', ['up']);

            throw $exception;
        }

        try {
            if ($force || in_array('composer.lock', $changedFiles, true)) {
                $this->step('PHP-Pakete installieren', $this->composerCommand());
            }

            if ($force || in_array('package-lock.json', $changedFiles, true) || in_array('package.json', $changedFiles, true)) {
                $this->step('Pakete der Oberfläche installieren', ['npm', 'install', '--no-save', '--no-audit', '--no-fund']);
            }

            $this->step('Oberfläche bauen', ['npm', 'run', 'build']);

            $this->artisan('Datenbanken anpassen', $this->tenantManager->isMultiTenant()
                ? ['tenants:migrate']
                : ['migrate', '--force']);

            $this->artisan('Zwischenspeicher leeren', ['optimize:clear']);
            $this->artisan('Wartungsmodus ausschalten', ['up']);
        } catch (Throwable $exception) {
            throw new UpdateFailedException($exception->getMessage(), maintenanceActive: true);
        }

        $report('Fertig.');

        return true;
    }

    private function target(): string
    {
        return 'origin/'.config('updates.branch');
    }

    private function fetch(): void
    {
        $this->git('Neuen Stand abholen', ['fetch', 'origin', config('updates.branch')]);
    }

    /**
     * Als anderer Benutzer (z. B. root) würden Dateien entstehen, die die
     * Website nicht mehr lesen oder ändern kann.
     */
    private function ensureCorrectUser(): void
    {
        if (function_exists('posix_geteuid') && posix_geteuid() !== fileowner(base_path('artisan'))) {
            throw new UpdateFailedException('Der Cronjob läuft unter einem anderen Benutzer als dem Besitzer der VEMA-Dateien. Bitte in Plesk bei der geplanten Aufgabe den Benutzer des Abonnements einstellen.');
        }
    }

    /**
     * @return list<string>
     */
    private function composerCommand(): array
    {
        $installed = File::exists(base_path('vendor/composer/installed.json'))
            ? File::json(base_path('vendor/composer/installed.json'))
            : [];

        return [
            ...$this->composerBinary(), 'install', '--no-interaction', '--prefer-dist', '--optimize-autoloader',
            // Entwicklungspakete nur, wenn sie bisher auch installiert waren.
            ...(($installed['dev'] ?? false) ? [] : ['--no-dev']),
        ];
    }

    /**
     * Plesk legt Composer außerhalb des PATH ab.
     *
     * @return list<string>
     */
    private function composerBinary(): array
    {
        $plesk = '/usr/lib/plesk-9.0/composer.phar';

        if (@is_file($plesk)) {
            return [PHP_BINARY, $plesk];
        }

        // Mit demselben PHP wie VEMA starten, das PHP im PATH ist am Server oft älter.
        $composer = (new ExecutableFinder)->find('composer');
        $startsWithPhp = $composer !== null && preg_match('/^#!.*php/', (string) @file_get_contents($composer, length: 100)) === 1;

        return $startsWithPhp ? [PHP_BINARY, $composer] : ['composer'];
    }

    /**
     * @param  list<string>  $arguments
     */
    private function git(string $label, array $arguments): string
    {
        return $this->step($label, ['git', ...$arguments])->output();
    }

    /**
     * @param  list<string>  $arguments
     */
    private function artisan(string $label, array $arguments): void
    {
        $this->step($label, [PHP_BINARY, 'artisan', ...$arguments, '--no-interaction', '--no-ansi']);
    }

    /**
     * @param  list<string>  $command
     */
    private function step(string $label, array $command): ProcessResult
    {
        ($this->report)('▶ '.$label);

        $result = Process::path(base_path())
            ->timeout(config('updates.step_timeout'))
            ->env([
                'PATH' => $this->path(),
                'NO_COLOR' => '1',
                'GIT_TERMINAL_PROMPT' => '0',
                'COMPOSER_NO_INTERACTION' => '1',
            ])
            ->run($command);

        $output = $this->clean($result->output()."\n".$result->errorOutput());

        if ($output !== '') {
            ($this->report)($output);
        }

        if ($result->failed()) {
            // Die Ursache steht meist am Anfang der Fehlerausgabe, das Ganze im Protokoll.
            $cause = $this->clean($result->errorOutput()) ?: $output;

            throw new UpdateFailedException('Schritt „'.$label.'“ ist fehlgeschlagen (Code '.$result->exitCode().').'.($cause !== '' ? "\n".mb_substr($cause, 0, 400) : ''));
        }

        return $result;
    }

    private function path(): string
    {
        $nodeVersions = glob('/opt/plesk/node/*/bin') ?: [];
        natsort($nodeVersions);

        return implode(PATH_SEPARATOR, array_filter([
            config('updates.path'),
            dirname(PHP_BINARY),
            ...array_reverse($nodeVersions),
            getenv('PATH') ?: null,
            ...(PHP_OS_FAMILY === 'Windows' ? [] : ['/usr/local/bin', '/usr/bin', '/bin']),
        ]));
    }

    /**
     * Farbcodes, Zugangsdaten in Adressen und überlange Ausgaben entfernen.
     */
    private function clean(string $output): string
    {
        $output = mb_scrub($output);
        $output = (string) preg_replace('/\e\[[0-9;?]*[A-Za-z]/', '', $output);
        $output = (string) preg_replace('#://[^/@\s]+@#', '://', $output);

        return mb_substr(trim($output), -6000);
    }
}
