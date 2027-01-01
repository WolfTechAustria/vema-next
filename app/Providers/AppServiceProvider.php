<?php

namespace App\Providers;

use App\Enums\Feature;
use App\Exceptions\MailQuotaExceededException;
use App\Http\Middleware\EnsureFeatureEnabled;
use App\Http\Middleware\EnsureUserCanManageHomepage;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\TenantSubscriptionItem;
use App\Rules\WithinStorageQuota;
use App\Services\ClubMailSender;
use App\Services\DemoMode;
use App\Services\HomepageHosts;
use App\Services\MailPosts\ImapMailPostInbox;
use App\Services\MailPosts\MailPostInbox;
use App\Services\MailQuota;
use App\Services\PlanCatalog;
use App\Services\PlanEntitlements;
use App\Services\ProblemRecorder;
use App\Services\StorageUsage;
use App\Services\TenantManager;
use App\Services\UploadLimits;
use Carbon\CarbonImmutable;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Cashier\Cashier;
use Livewire\Livewire;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(DemoMode::class);
        $this->app->scoped(TenantManager::class);
        $this->app->scoped(ClubMailSender::class);
        $this->app->scoped(PlanEntitlements::class);
        $this->app->scoped(PlanCatalog::class);
        $this->app->scoped(MailQuota::class);
        $this->app->scoped(StorageUsage::class);
        $this->app->scoped(HomepageHosts::class);
        $this->app->scoped(ProblemRecorder::class);
        $this->app->bind(MailPostInbox::class, ImapMailPostInbox::class);

        // Bezahlung der Pakete: eigener Webhook (routes/central.php).
        Cashier::ignoreRoutes();
        Cashier::useCustomerModel(Tenant::class);
        Cashier::useSubscriptionModel(TenantSubscription::class);
        Cashier::useSubscriptionItemModel(TenantSubscriptionItem::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureTenancy();
        $this->configureDemoMode();
        $this->configureClubMailSender();
        $this->configurePlanFeatures();
        $this->configureUploads();
        $this->configureMailQuota();
        $this->configureProblemRecording();
    }

    /**
     * Probleme für den Plattform-Admin festhalten (nur Plattform-Betrieb).
     */
    protected function configureProblemRecording(): void
    {
        if (app(TenantManager::class)->isMultiTenant()) {
            Event::listen(fn (MessageLogged $event) => app(ProblemRecorder::class)->fromLog($event));
        }
    }

    /**
     * Temporäre Livewire-Uploads: standardmäßig nur 12 MB – PDFs dürfen bis
     * 20 MB groß sein (die eigentliche Prüfung erfolgt je Feld).
     */
    protected function configureUploads(): void
    {
        config(['livewire.temporary_file_upload.rules' => [
            'required',
            'file',
            'max:'.UploadLimits::TEMPORARY_UPLOAD_MAX_KB,
            // Speicher laut Paket (Plattform-Betrieb) — gilt so für jeden Upload.
            new WithinStorageQuota,
        ]]);
    }

    /**
     * Monatliches E-Mail-Kontingent (Plattform-Betrieb): vor dem Versand
     * prüfen, danach je Empfänger zählen. Livewire-Aktionen zeigen eine
     * Meldung statt eines Fehlers.
     */
    protected function configureMailQuota(): void
    {
        Event::listen(function (MessageSending $event): void {
            if (MailQuota::counts($event->data['__laravel_mailable'] ?? null)) {
                app(MailQuota::class)->ensureAvailable(self::recipientCount($event->message));
            }
        });

        Event::listen(function (MessageSent $event): void {
            if (MailQuota::counts($event->data['__laravel_mailable'] ?? null)) {
                app(MailQuota::class)->record(self::recipientCount($event->message));
            }
        });

        Livewire::listen('exception', function ($component, Throwable $exception, callable $stopPropagation): void {
            if ($exception instanceof MailQuotaExceededException) {
                session()->flash('error', $exception->getMessage());
                $stopPropagation();
            }
        });
    }

    private static function recipientCount(RawMessage $message): int
    {
        if (! $message instanceof Email) {
            return 1;
        }

        return max(1, count($message->getTo()) + count($message->getCc()) + count($message->getBcc()));
    }

    /**
     * @feature('duty_plan') … @endfeature — blendet Inhalte aus, deren Funktion
     * im Paket des Vereins fehlt (im Modus "single" immer sichtbar).
     */
    protected function configurePlanFeatures(): void
    {
        Blade::if('feature', fn (string $feature): bool => app(PlanEntitlements::class)->allows(Feature::from($feature)));

        // Auch Livewire-Aktionen auf einer bereits geöffneten Seite prüfen.
        Livewire::addPersistentMiddleware([EnsureFeatureEnabled::class, EnsureUserCanManageHomepage::class]);
    }

    /**
     * Plattform-Betrieb (TENANCY_MODE=multi): bis ein Verein erkannt ist,
     * arbeitet alles gegen die zentrale Datenbank (siehe IdentifyTenant).
     */
    protected function configureTenancy(): void
    {
        $tenantManager = app(TenantManager::class);

        if ($tenantManager->isMultiTenant()) {
            $tenantManager->bootLandlord();
        }
    }

    /**
     * Absender und Mailserver aus den Vereinseinstellungen statt aus .env, sofern hinterlegt.
     * Wird erst gesetzt, wenn der MailManager tatsächlich gebraucht wird —
     * so kostet nicht jeder Request eine Abfrage, und die Mailer übernehmen
     * die Adresse beim Erzeugen (auch für die IMAP-Kopie).
     */
    protected function configureClubMailSender(): void
    {
        $this->app->afterResolving('mail.manager', function (MailManager $manager): void {
            $sender = app(ClubMailSender::class);
            $sender->register($manager);
            $sender->apply();
        });

        Event::listen(function (MessageSending $event): void {
            app(ClubMailSender::class)->prepare($event->data['__laravel_mailable'] ?? null);
        });
    }

    /**
     * Mails aus dem Testmodus bekommen ein "[TEST]" in den Betreff.
     */
    protected function configureDemoMode(): void
    {
        Event::listen(function (MessageSending $event): void {
            if (app(DemoMode::class)->isActive()) {
                $event->message->subject('[TEST] '.$event->message->getSubject());
            }
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
