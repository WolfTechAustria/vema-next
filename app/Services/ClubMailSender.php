<?php

namespace App\Services;

use App\Mail\Transports\ClubTransport;
use App\Models\Setting;
use Illuminate\Database\QueryException;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Str;

/**
 * Setzt Absender und Mailserver aus den Vereinseinstellungen (sonst .env).
 * Merkt sich die Werte aus der Konfiguration, damit beim Wechsel zu einem
 * Verein ohne eigene Angaben wieder diese gelten.
 */
class ClubMailSender
{
    private const MAILER = 'club';

    /**
     * @var array{address: ?string, name: ?string}|null
     */
    private ?array $configuredFrom = null;

    private ?string $configuredMailer = null;

    private bool $mayFallBack = false;

    /**
     * Macht den Versand über den Mailserver des Vereins bekannt.
     */
    public function register(MailManager $manager): void
    {
        $manager->extend(self::MAILER, fn (array $config) => new ClubTransport(
            $manager->createSymfonyTransport(['transport' => 'smtp', ...$config['smtp']]),
            fn () => $manager->mailer($this->configuredMailer)->getSymfonyTransport(),
            $this,
        ));
    }

    public function apply(): void
    {
        $this->rememberConfigured();

        // Plattform-Domain ohne Verein: keine Vereinseinstellungen vorhanden.
        $tenantManager = app(TenantManager::class);

        if ($tenantManager->isMultiTenant() && $tenantManager->current() === null) {
            $this->reset();

            return;
        }

        try {
            $setting = Setting::current();
        } catch (QueryException) {
            // Vereinsdatenbank wird gerade erst eingerichtet (noch ohne Tabellen).
            $this->reset();

            return;
        }

        config(['mail.from' => filled($setting->mail_from_address)
            ? [
                'address' => $setting->mail_from_address,
                'name' => $setting->mail_from_name ?: $setting->name,
            ]
            : $this->configuredFrom,
        ]);

        $this->applyMailer($setting);
    }

    /**
     * Absender und Mailserver aus der Konfiguration wiederherstellen (kein Verein aktiv).
     */
    public function reset(): void
    {
        $this->rememberConfigured();

        config(['mail.from' => $this->configuredFrom]);
        $this->resetMailer();
    }

    /**
     * Vor jedem Versand: Darf die Mail notfalls über den Server der Installation gehen?
     */
    public function prepare(?string $mailableClass): void
    {
        $this->mayFallBack = $mailableClass !== null
            && (! MailQuota::counts($mailableClass) || Str::startsWith($mailableClass, 'App\\Mail\\Central\\'));
    }

    /**
     * Absender für den Ersatzversand; null = Mail darf nur über den Verein gehen.
     */
    public function fallbackFrom(): ?string
    {
        return $this->mayFallBack ? ($this->configuredFrom['address'] ?? null) : null;
    }

    private function applyMailer(Setting $setting): void
    {
        if (! $setting->hasOwnSmtpAccount()) {
            $this->resetMailer();

            return;
        }

        config([
            'mail.default' => self::MAILER,
            'mail.mailers.'.self::MAILER => [
                'transport' => self::MAILER,
                'smtp' => [
                    'host' => $setting->smtp_host,
                    'port' => $setting->smtp_port ?: 465,
                    'username' => $setting->smtp_username,
                    'password' => $setting->smtp_password,
                    // Zugangsdaten nie unverschlüsselt übertragen.
                    'require_tls' => true,
                    'timeout' => 10,
                    'local_domain' => config('mail.mailers.smtp.local_domain') ?: 'localhost',
                ],
            ],
        ]);
    }

    private function resetMailer(): void
    {
        if (config('mail.default') === self::MAILER) {
            config(['mail.default' => $this->configuredMailer, 'mail.mailers.'.self::MAILER => null]);
        }
    }

    private function rememberConfigured(): void
    {
        $this->configuredFrom ??= [
            'address' => config('mail.from.address'),
            'name' => config('mail.from.name'),
        ];

        $this->configuredMailer ??= config('mail.default');
    }
}
