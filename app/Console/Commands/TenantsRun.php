<?php

namespace App\Console\Commands;

use App\Enums\ClubProblemHint;
use App\Models\Tenant;
use App\Services\ClubProblems;
use App\Services\ProblemRecorder;
use App\Services\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Symfony\Component\Console\Output\BufferedOutput;
use Throwable;

class TenantsRun extends Command
{
    protected $signature = 'tenants:run
        {artisanCommand : Auszuführender Befehl samt Optionen, z. B. "demo:reset --if-nightly"}
        {--tenant= : Nur für diesen Verein (Slug)}';

    protected $description = 'Führt einen Artisan-Befehl für jeden freigeschalteten Verein aus (im Modus "single" einmal)';

    public function handle(TenantManager $tenantManager, ProblemRecorder $problems): int
    {
        $artisanCommand = (string) $this->argument('artisanCommand');

        if (! $tenantManager->isMultiTenant()) {
            return Artisan::call($artisanCommand, [], $this->output);
        }

        if ($slug = $this->option('tenant')) {
            $tenant = Tenant::query()->where('slug', $slug)->first();

            if (! $tenant) {
                $this->error("Verein {$slug} nicht gefunden.");

                return self::FAILURE;
            }

            return $tenantManager->runFor($tenant, fn () => Artisan::call($artisanCommand, [], $this->output));
        }

        $failed = 0;

        $tenantManager->eachAccessible(function (Tenant $tenant) use ($artisanCommand, $problems, &$failed): void {
            $this->components->info("Verein {$tenant->slug}");

            $output = new BufferedOutput($this->output->getVerbosity(), $this->output->isDecorated());

            // Ein fehlerhafter Verein darf die übrigen nicht blockieren.
            $exitCode = $problems->duringTask($artisanCommand, function () use ($artisanCommand, $output, $tenant): int {
                try {
                    return Artisan::call($artisanCommand, [], $output);
                } catch (Throwable $exception) {
                    report($exception);
                    $this->components->error("{$tenant->slug}: {$exception->getMessage()}");

                    return self::FAILURE;
                }
            }, fn (): string => $this->show($output));

            $this->show($output);

            if ($exitCode !== self::SUCCESS) {
                $failed++;
            } elseif (Str::startsWith($artisanCommand, 'homepage:fetch-mail-posts')) {
                app(ClubProblems::class)->resolve(ClubProblemHint::MailPosts);
            }
        });

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Gibt die gesammelte Ausgabe weiter und liefert sie ohne Farbcodes zurück.
     */
    private function show(BufferedOutput $output): string
    {
        $text = $output->fetch();

        if ($text !== '') {
            $this->output->write($text);
        }

        return (string) preg_replace('/\e\[[\d;]*m/', '', $text);
    }
}
