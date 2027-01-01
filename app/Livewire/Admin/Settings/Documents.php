<?php

namespace App\Livewire\Admin\Settings;

use App\Models\RecipientGroup;
use App\Models\Setting;
use App\Rules\PublicMailHost;
use App\Services\ActivityLogger;
use App\Services\ClubBranding;
use App\Services\DemoMode;
use App\Services\ImapSentMailService;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

class Documents extends Component
{
    use WithFileUploads;

    /**
     * Upload-Property → Branding-Slot.
     *
     * @var array<string, string>
     */
    private const UPLOAD_SLOTS = [
        'logoUpload' => 'logo',
        'letterheadUpload' => 'letterhead',
        'listBackgroundUpload' => 'list_background',
        'signature1Upload' => 'signature_1',
        'signature2Upload' => 'signature_2',
    ];

    /**
     * @var array<string, string>
     */
    private const LETTER_ACTIVITY_LABELS = [
        'letter_place' => 'Ort in der Datumszeile',
        'signatory_1_title' => 'Unterzeichner 1 – Funktion',
        'signatory_1_name' => 'Unterzeichner 1 – Name',
        'signatory_1_image_height' => 'Unterzeichner 1 – Höhe der Unterschrift (mm)',
        'signatory_2_title' => 'Unterzeichner 2 – Funktion',
        'signatory_2_name' => 'Unterzeichner 2 – Name',
        'signatory_2_image_height' => 'Unterzeichner 2 – Höhe der Unterschrift (mm)',
    ];

    /**
     * @var array<string, string>
     */
    private const LIST_ACTIVITY_LABELS = [
        'list_margin_top' => 'Listen-Rand oben',
        'list_margin_right' => 'Listen-Rand rechts',
        'list_margin_bottom' => 'Listen-Rand unten',
        'list_margin_left' => 'Listen-Rand links',
    ];

    /**
     * @var array<string, string>
     */
    private const MAIL_ACTIVITY_LABELS = [
        'mail_from_address' => 'Absender-Adresse',
        'mail_from_name' => 'Absender-Name',
        'birthday_recipient_group' => 'Empfängergruppe für Geburtstags-Benachrichtigungen',
        'smtp_host' => 'SMTP-Server',
        'smtp_port' => 'SMTP-Port',
        'smtp_username' => 'SMTP-Benutzername',
        'smtp_password' => 'SMTP-Passwort',
        'imap_host' => 'IMAP-Server',
        'imap_port' => 'IMAP-Port',
        'imap_encryption' => 'IMAP-Verschlüsselung',
        'imap_username' => 'IMAP-Benutzername',
        'imap_password' => 'IMAP-Passwort',
        'imap_sent_folder' => 'Gesendet-Ordner',
        'imap_validate_cert' => 'Zertifikat prüfen',
    ];

    public string $letter_place = '';

    public string $signatory_1_title = '';

    public string $signatory_1_name = '';

    public string $signatory_2_title = '';

    public string $signatory_2_name = '';

    public int $signatory_1_image_height = ClubBranding::DEFAULT_SIGNATURE_HEIGHT;

    public int $signatory_2_image_height = ClubBranding::DEFAULT_SIGNATURE_HEIGHT;

    public ?TemporaryUploadedFile $logoUpload = null;

    public ?TemporaryUploadedFile $letterheadUpload = null;

    public ?TemporaryUploadedFile $listBackgroundUpload = null;

    public int $list_margin_top = 15;

    public int $list_margin_right = 15;

    public int $list_margin_bottom = 15;

    public int $list_margin_left = 15;

    public ?TemporaryUploadedFile $signature1Upload = null;

    public ?TemporaryUploadedFile $signature2Upload = null;

    public string $mail_from_address = '';

    public string $mail_from_name = '';

    public string $birthday_recipient_group = '';

    public string $smtp_host = '';

    public string $smtp_port = '465';

    public string $smtp_username = '';

    /**
     * Wird nie vorbefüllt; leer lassen = bisheriges Passwort behalten.
     */
    public string $smtp_password = '';

    public string $imap_host = '';

    public string $imap_port = '';

    public string $imap_encryption = 'ssl';

    public bool $imap_validate_cert = true;

    public string $imap_username = '';

    /**
     * Wird nie vorbefüllt; leer lassen = bisheriges Passwort behalten.
     */
    public string $imap_password = '';

    public string $imap_sent_folder = '';

    public function mount(): void
    {
        $setting = Setting::current();

        $this->letter_place = $setting->letter_place ?? '';
        $this->signatory_1_title = $setting->signatory_1_title ?? '';
        $this->signatory_1_name = $setting->signatory_1_name ?? '';
        $this->signatory_2_title = $setting->signatory_2_title ?? '';
        $this->signatory_2_name = $setting->signatory_2_name ?? '';

        $this->signatory_1_image_height = app(ClubBranding::class)->signatureHeight(1);
        $this->signatory_2_image_height = app(ClubBranding::class)->signatureHeight(2);

        $margins = app(ClubBranding::class)->listMargins();
        $this->list_margin_top = $margins['top'];
        $this->list_margin_right = $margins['right'];
        $this->list_margin_bottom = $margins['bottom'];
        $this->list_margin_left = $margins['left'];

        $this->mail_from_address = $setting->mail_from_address ?? '';
        $this->mail_from_name = $setting->mail_from_name ?? '';
        $this->birthday_recipient_group = $setting->birthday_recipient_group ?? '';

        $this->smtp_host = $setting->smtp_host ?? '';
        $this->smtp_port = (string) ($setting->smtp_port ?: 465);
        $this->smtp_username = $setting->smtp_username ?? '';

        $this->imap_host = $setting->imap_host ?? '';
        $this->imap_port = $setting->imap_port ? (string) $setting->imap_port : '';
        $this->imap_encryption = $setting->imap_encryption ?? 'ssl';
        $this->imap_validate_cert = (bool) ($setting->imap_validate_cert ?? true);
        $this->imap_username = $setting->imap_username ?? '';
        $this->imap_sent_folder = $setting->imap_sent_folder ?? '';
    }

    public function saveLetter(): void
    {
        $signatureHeight = ['required', 'integer', 'between:'.ClubBranding::MIN_SIGNATURE_HEIGHT.','.ClubBranding::MAX_SIGNATURE_HEIGHT];

        $validated = $this->validate([
            'letter_place' => ['nullable', 'string', 'max:100'],
            'signatory_1_title' => ['nullable', 'string', 'max:100'],
            'signatory_1_name' => ['nullable', 'string', 'max:100'],
            'signatory_2_title' => ['nullable', 'string', 'max:100'],
            'signatory_2_name' => ['nullable', 'string', 'max:100'],
            'signatory_1_image_height' => $signatureHeight,
            'signatory_2_image_height' => $signatureHeight,
        ]);

        $before = $this->letterSnapshot();

        Setting::current()->update(array_map(
            fn (string|int|null $value): string|int|null => $value ?: null,
            $validated
        ));

        $changes = ActivityLogger::changes(
            $before,
            $this->letterSnapshot(),
            self::LETTER_ACTIVITY_LABELS
        );

        if ($changes !== []) {
            ActivityLogger::log(
                'settings.letter_updated',
                'Briefeinstellungen wurden geändert.',
                changes: $changes
            );
        }

        session()->flash('success', 'Briefeinstellungen wurden gespeichert.');
    }

    /**
     * @return array<string, mixed>
     */
    private function letterSnapshot(): array
    {
        $branding = app(ClubBranding::class);

        return [
            ...Setting::current()->only(array_keys(self::LETTER_ACTIVITY_LABELS)),
            'signatory_1_image_height' => $branding->signatureHeight(1),
            'signatory_2_image_height' => $branding->signatureHeight(2),
        ];
    }

    public function saveListLayout(): void
    {
        $validated = $this->validate([
            'list_margin_top' => ['required', 'integer', 'between:0,100'],
            'list_margin_right' => ['required', 'integer', 'between:0,100'],
            'list_margin_bottom' => ['required', 'integer', 'between:0,100'],
            'list_margin_left' => ['required', 'integer', 'between:0,100'],
        ]);

        $before = Setting::current()->only(array_keys(self::LIST_ACTIVITY_LABELS));

        Setting::current()->update($validated);

        $changes = ActivityLogger::changes(
            $before,
            Setting::current()->fresh()->only(array_keys(self::LIST_ACTIVITY_LABELS)),
            self::LIST_ACTIVITY_LABELS
        );

        if ($changes !== []) {
            ActivityLogger::log(
                'settings.list_layout_updated',
                'Seitenränder für Listen wurden geändert.',
                changes: $changes
            );
        }

        session()->flash('success', 'Seitenränder für Listen wurden gespeichert.');
    }

    /**
     * Uploads werden sofort nach der Auswahl gespeichert.
     */
    public function updated(string $property): void
    {
        if (! isset(self::UPLOAD_SLOTS[$property]) || $this->{$property} === null) {
            return;
        }

        $slot = self::UPLOAD_SLOTS[$property];

        if ($this->brandingLocked()) {
            $this->reset($property);

            return;
        }

        $this->validateOnly($property, [
            $property => in_array($slot, ['letterhead', 'list_background'], true)
                ? ['file', 'mimes:pdf', 'max:10240']
                : ['image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        app(ClubBranding::class)->store($slot, $this->{$property});

        $this->reset($property);

        ActivityLogger::log(
            'settings.branding_uploaded',
            'Datei „'.$this->slotLabel($slot).'“ wurde hochgeladen.'
        );

        session()->flash('success', $this->slotLabel($slot).' wurde gespeichert.');
    }

    public function removeFile(string $slot): void
    {
        if ($this->brandingLocked() || ! array_key_exists($slot, ClubBranding::SLOTS)) {
            return;
        }

        app(ClubBranding::class)->delete($slot);

        ActivityLogger::log(
            'settings.branding_removed',
            'Datei „'.$this->slotLabel($slot).'“ wurde entfernt.'
        );

        session()->flash('success', $this->slotLabel($slot).' wurde entfernt.');
    }

    public function saveMail(): void
    {
        $this->smtp_host = trim($this->smtp_host);
        $this->smtp_username = trim($this->smtp_username);

        $validated = $this->validate([
            'mail_from_address' => ['nullable', 'required_with:smtp_host', 'email', 'max:150'],
            'mail_from_name' => ['nullable', 'string', 'max:150'],
            'birthday_recipient_group' => ['nullable', 'string', Rule::exists(RecipientGroup::class, 'name')],
            'smtp_host' => ['nullable', 'string', 'max:150', new PublicMailHost],
            'smtp_port' => ['required', Rule::in(['465', '587'])],
            'smtp_username' => ['nullable', 'required_with:smtp_host', 'string', 'max:150'],
            'smtp_password' => [Rule::requiredIf(fn (): bool => $this->needsSmtpPassword()), 'nullable', 'string', 'max:255'],
            'imap_host' => ['nullable', 'string', 'max:150'],
            'imap_port' => ['nullable', 'integer', 'between:1,65535'],
            'imap_encryption' => ['required', Rule::in(['ssl', 'tls', 'starttls', 'notls'])],
            'imap_validate_cert' => ['boolean'],
            'imap_username' => ['nullable', 'required_with:imap_host', 'string', 'max:150'],
            'imap_password' => ['nullable', 'string', 'max:255'],
            'imap_sent_folder' => ['nullable', 'string', 'max:150'],
        ], [
            'mail_from_address.required_with' => 'Für den eigenen Mailserver bitte auch die Absender-Adresse eintragen.',
            'smtp_username.required_with' => 'Bitte den Benutzernamen des Postfachs eintragen.',
            'smtp_password.required' => 'Bitte das Passwort des Postfachs eintragen.',
        ]);

        $attributes = [
            'mail_from_address' => $validated['mail_from_address'] ?: null,
            'mail_from_name' => $validated['mail_from_name'] ?: null,
            'birthday_recipient_group' => $validated['birthday_recipient_group'] ?: null,
            'smtp_host' => $validated['smtp_host'] ?: null,
            'smtp_port' => $validated['smtp_host'] ? (int) $validated['smtp_port'] : null,
            'smtp_username' => $validated['smtp_username'] ?: null,
            'imap_host' => $validated['imap_host'] ?: null,
            'imap_port' => $validated['imap_port'] ?: null,
            'imap_encryption' => $validated['imap_encryption'],
            'imap_validate_cert' => $validated['imap_validate_cert'],
            'imap_username' => $validated['imap_username'] ?: null,
            'imap_sent_folder' => $validated['imap_sent_folder'] ?: null,
        ];

        if (filled($validated['imap_password'])) {
            $attributes['imap_password'] = $validated['imap_password'];
        }

        if (filled($validated['smtp_password'])) {
            $attributes['smtp_password'] = $validated['smtp_password'];
        }

        if ($attributes['smtp_host'] === null) {
            $attributes['smtp_password'] = null;
        }

        if ($attributes['imap_host'] === null) {
            $attributes['imap_password'] = null;
        }

        $before = Setting::current()->only(array_keys(self::MAIL_ACTIVITY_LABELS));

        Setting::current()->update($attributes);

        $this->imap_password = '';
        $this->smtp_password = '';

        $changes = ActivityLogger::changes(
            $before,
            Setting::current()->fresh()->only(array_keys(self::MAIL_ACTIVITY_LABELS)),
            self::MAIL_ACTIVITY_LABELS,
            masked: ['imap_password', 'smtp_password']
        );

        if ($changes !== []) {
            ActivityLogger::log(
                'settings.mail_updated',
                'E-Mail-Einstellungen wurden geändert.',
                changes: $changes
            );
        }

        session()->flash('success', 'E-Mail-Einstellungen wurden gespeichert.');
    }

    /**
     * Neuer Server oder neues Postfach: Das gespeicherte Passwort darf nicht
     * ungefragt an einen anderen Server gehen.
     */
    private function needsSmtpPassword(): bool
    {
        $setting = Setting::current();

        return $this->smtp_host !== '' && (
            blank($setting->smtp_password)
            || $setting->smtp_host !== $this->smtp_host
            || $setting->smtp_username !== $this->smtp_username
        );
    }

    /**
     * Schickt eine Testmail mit den gespeicherten Einstellungen an den angemeldeten Benutzer.
     */
    public function sendTestMail(): void
    {
        $email = (string) auth()->user()?->email;

        try {
            Mail::raw(
                'Diese Testmail wurde mit den gespeicherten E-Mail-Einstellungen verschickt.',
                fn (Message $message) => $message->to($email)->subject('Testmail aus VEMA'),
            );
        } catch (Throwable $exception) {
            session()->flash('error', 'Testmail konnte nicht verschickt werden: '.$exception->getMessage());

            return;
        }

        session()->flash('success', 'Testmail an '.$email.' verschickt. Bitte dort auch den Absender prüfen.');
    }

    /**
     * Prüft das gespeicherte IMAP-Konto (eigenes oder aus .env).
     */
    public function testImap(ImapSentMailService $imapSentMailService): void
    {
        try {
            $client = $imapSentMailService->makeClient();
            $client->connect();

            $sentFolder = $imapSentMailService->accountConfig()['sent_folder'];
            $folderExists = $client->getFolderByPath($sentFolder) !== null;

            $client->disconnect();
        } catch (Throwable $exception) {
            session()->flash('error', 'IMAP-Verbindung fehlgeschlagen: '.$exception->getMessage());

            return;
        }

        if (! $folderExists) {
            session()->flash('error', 'IMAP-Verbindung erfolgreich, aber der Gesendet-Ordner „'.$sentFolder.'“ wurde nicht gefunden.');

            return;
        }

        session()->flash('success', 'IMAP-Verbindung erfolgreich, Gesendet-Ordner gefunden.');
    }

    /**
     * Dateien liegen außerhalb der Test-DB und würden im Testmodus die
     * Live-Dateien überschreiben.
     */
    private function brandingLocked(): bool
    {
        return app(DemoMode::class)->isActive();
    }

    private function slotLabel(string $slot): string
    {
        return match ($slot) {
            'logo' => 'Logo',
            'letterhead' => 'Briefpapier',
            'list_background' => 'Hintergrund für Listen',
            'signature_1' => 'Unterschrift 1',
            'signature_2' => 'Unterschrift 2',
        };
    }

    public function render(ClubBranding $branding)
    {
        $setting = Setting::current();

        return view('livewire.admin.settings.documents', [
            'isDemoActive' => $this->brandingLocked(),
            'logoUrl' => $branding->logoUrl(),
            'hasLetterhead' => $branding->letterheadPath() !== null,
            'hasListBackground' => $branding->listBackgroundPath() !== null,
            'hasSignature' => [
                1 => $branding->path('signature_1') !== null,
                2 => $branding->path('signature_2') !== null,
            ],
            'signatureUrls' => [
                1 => $branding->signaturePreviewUrl(1),
                2 => $branding->signaturePreviewUrl(2),
            ],
            'hasStoredSmtpPassword' => filled($setting->smtp_password),
            'hasStoredImapPassword' => filled($setting->imap_password),
            'defaultBirthdayGroup' => config('birthday.recipient_group'),
            'recipientGroups' => RecipientGroup::query()->orderBy('name')->pluck('name'),
        ])
            ->layout('layouts.app', [
                'title' => 'Briefpapier & E-Mail | VEMA',
                'heading' => 'Einstellungen',
            ]);
    }
}
