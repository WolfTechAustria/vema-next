<?php

namespace App\Console\Commands;

use App\Enums\PlatformUpdateStatus;
use App\Exceptions\UpdateFailedException;
use App\Mail\Central\PlatformUpdateMail;
use App\Models\PlatformUpdate;
use App\Services\SystemUpdater;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class VemaUpdate extends Command
{
    protected $signature = 'vema:update
        {--pending : Nächsten Auftrag aus dem Plattform-Admin ausführen (Scheduler)}
        {--force : Alle Schritte ausführen, auch wenn der Stand schon aktuell ist}';

    protected $description = 'Spielt die neueste Version von VEMA ein (mit Wartungsseite)';

    public function handle(SystemUpdater $updater): int
    {
        if ($this->option('pending')) {
            $this->runPending($updater);

            return self::SUCCESS;
        }

        try {
            $updater->install(fn (string $line) => $this->line($line), (bool) $this->option('force'));
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            if ($exception instanceof UpdateFailedException && $exception->maintenanceActive) {
                $this->warn('Der Wartungsmodus ist noch aktiv. Nach dem Beheben "php artisan vema:update --force" ausführen.');
            }

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function runPending(SystemUpdater $updater): void
    {
        $update = PlatformUpdate::nextDue();

        if ($update === null || ! $update->claim()) {
            return;
        }

        try {
            if ($update->kind === PlatformUpdate::CHECK) {
                $update->details = $updater->check();
            } else {
                $installed = $updater->install($update->appendLog(...), $update->forced, $update->secret);
                $update->details = ['installed' => $installed];
            }

            $update->status = PlatformUpdateStatus::Succeeded;
        } catch (Throwable $exception) {
            report($exception);

            $update->status = PlatformUpdateStatus::Failed;
            $update->error = $exception->getMessage();
            $update->details = ['maintenance' => $exception instanceof UpdateFailedException && $exception->maintenanceActive];
        }

        $update->finished_at = now();
        $update->save();

        $recipient = config('tenancy.platform_admin_email');

        if ($update->kind === PlatformUpdate::INSTALL && $recipient) {
            rescue(fn () => Mail::to($recipient)->send(new PlatformUpdateMail($update)));
        }
    }
}
