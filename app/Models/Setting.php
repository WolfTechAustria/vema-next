<?php

namespace App\Models;

use App\Enums\DemoResetMode;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $table = 'tb_settings';

    protected $primaryKey = 'settingsID';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'demo_enabled' => 'boolean',
            'bank_csv_mapping' => 'array',
            'fee_manual_payments_to_cash_book' => 'boolean',
            'dashboard_modules' => 'array',
            'member_columns' => 'array',
            'demo_reset_mode' => DemoResetMode::class,
            'demo_last_reset_at' => 'datetime',
            'imap_port' => 'integer',
            'imap_validate_cert' => 'boolean',
            'imap_password' => 'encrypted',
            'smtp_port' => 'integer',
            'smtp_password' => 'encrypted',
            'application_enabled' => 'boolean',
            'application_signature' => 'boolean',
            'application_notify_emails' => 'array',
            'application_fields' => 'array',
            'application_membership_types' => 'array',
            'application_consents' => 'array',
            'duty_swaps_enabled' => 'boolean',
            'duty_swap_requires_approval' => 'boolean',
            'duty_swap_deadline_hours' => 'integer',
            'duty_swap_notify_emails' => 'array',
            'sepa_lead_days' => 'integer',
            'two_factor_required' => 'boolean',
        ];
    }

    /**
     * Ort in der Datumszeile von Briefen („Angerberg, am …“).
     */
    public function letterPlace(): string
    {
        return $this->letter_place ?: ($this->city ?? '');
    }

    /**
     * Datumszeile für Briefe, z. B. „Angerberg, am 26.09.2026“.
     */
    public function letterDateLine(): string
    {
        $date = 'am '.now()->format('d.m.Y');
        $place = $this->letterPlace();

        return $place !== '' ? $place.', '.$date : $date;
    }

    /**
     * Empfängergruppe für Geburtstags-Benachrichtigungen; ohne eigene
     * Einstellung gilt der Wert aus config/birthday.php.
     */
    public function birthdayRecipientGroupName(): string
    {
        return $this->birthday_recipient_group ?: (string) config('birthday.recipient_group');
    }

    /**
     * Eigenes IMAP-Konto nur, wenn ein Host hinterlegt ist — sonst gilt die
     * Konfiguration aus .env (config/imap.php).
     */
    public function hasOwnImapAccount(): bool
    {
        return filled($this->imap_host);
    }

    /**
     * Versand über den Mailserver des Vereins — sonst über den der Installation.
     */
    public function hasOwnSmtpAccount(): bool
    {
        return filled($this->smtp_host) && filled($this->mail_from_address);
    }

    /**
     * Es gibt genau eine Einstellungen-Zeile für den ganzen Verein.
     */
    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'name' => 'VEMA',
        ]);
    }
}
