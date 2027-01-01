<?php

namespace App\Console\Commands;

use App\Mail\Central\PlatformProblemsMail;
use App\Models\PlatformProblem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotifyPlatformProblems extends Command
{
    protected $signature = 'platform-problems:notify';

    protected $description = 'Informiert den Betreiber per E-Mail über neue Fehlerseiten';

    public function handle(): int
    {
        $problems = PlatformProblem::query()->dueForNotification()->with('tenant')->orderBy('id')->get();
        $recipient = config('tenancy.platform_admin_email');

        if ($problems->isEmpty() || ! $recipient) {
            return self::SUCCESS;
        }

        try {
            Mail::to($recipient)->send(new PlatformProblemsMail($problems));
            $notifiedAt = now();
        } catch (Throwable $exception) {
            report($exception);

            // In einer Stunde noch einmal versuchen, nicht jede Minute.
            $notifiedAt = now()->subDay()->addHour();
        }

        PlatformProblem::query()->whereKey($problems->modelKeys())->update(['notified_at' => $notifiedAt]);

        return self::SUCCESS;
    }
}
