<?php

namespace App\Livewire\MemberAuth;

use App\Mail\MemberMagicLoginMail;
use App\Models\Member;
use App\Services\ImapSentMailService;
use App\Services\MemberLogin;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Login extends Component
{
    /**
     * Maximale Anzahl an Login-Link-Anfragen je E-Mail-Adresse und IP
     * innerhalb von zehn Minuten.
     */
    private const MAX_LINK_REQUESTS = 3;

    /**
     * Am iPhone lädt die App neu, wenn man zum Postfach und zurück wechselt.
     */
    private const SESSION_KEY = 'member_login_email';

    public string $email = '';

    /**
     * Adresse, an die der Code ging. Gesetzt, sobald einer eingegeben werden kann.
     */
    #[Locked]
    public ?string $codeEmail = null;

    public string $code = '';

    /**
     * Rückmeldung nach dem Anfordern des Links.
     *
     * Heißt bewusst nicht $message: @error/@enderror im Blade-Template
     * überschreibt und entfernt eine gleichnamige Variable.
     */
    public ?string $statusMessage = null;

    /**
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'email' => [
                'required',
                'email:rfc,filter',
                'max:255',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'email.required' => 'Bitte gib deine E-Mail-Adresse ein.',
            'email.email' => 'Bitte gib eine gültige E-Mail-Adresse ein (z. B. name@beispiel.at).',
            'email.max' => 'Die E-Mail-Adresse darf höchstens 255 Zeichen lang sein.',
        ];
    }

    public function mount(): void
    {
        $requested = session(self::SESSION_KEY);

        if (is_array($requested) && $requested['expires_at'] > now()->getTimestamp()) {
            $this->codeEmail = $requested['email'];
        }
    }

    public function updatedEmail(): void
    {
        $this->email = trim($this->email);
        $this->statusMessage = null;

        if ($this->email !== '') {
            $this->validateOnly('email');
        } else {
            $this->resetErrorBag('email');
        }
    }

    /**
     * Meldet mit dem Code aus der E-Mail an, in genau diesem Browser.
     */
    public function loginWithCode(MemberLogin $memberLogin): void
    {
        abort_if($this->codeEmail === null, 403);

        $code = (string) preg_replace('/\D/', '', $this->code);

        if (strlen($code) !== 6 || ! $memberLogin->acceptsCode($this->codeEmail, $code)) {
            $this->addError('code', 'Der Code ist falsch oder abgelaufen. Nach mehreren falschen Eingaben brauchst du einen neuen.');

            return;
        }

        $target = $memberLogin->complete($this->codeEmail);

        session()->forget(self::SESSION_KEY);

        $this->redirect($target);
    }

    /**
     * Zurück zur Eingabe der E-Mail-Adresse.
     */
    public function startOver(): void
    {
        session()->forget(self::SESSION_KEY);

        $this->reset('codeEmail', 'code', 'statusMessage');
        $this->resetErrorBag();
    }

    public function requestLoginLink(MemberLogin $memberLogin): void
    {
        $this->email = trim($this->email);
        $this->statusMessage = null;

        $this->validate();

        $throttleKey = 'member-login-link:'.Str::lower($this->email).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LINK_REQUESTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);

            $this->addError(
                'email',
                'Es wurden bereits mehrere Login-Links angefordert. Bitte prüfe dein Postfach (auch den Spam-Ordner) oder versuche es in '.$minutes.' '.($minutes === 1 ? 'Minute' : 'Minuten').' erneut.'
            );

            return;
        }

        RateLimiter::hit($throttleKey, 600);

        // Auch bei unbekannter Adresse, damit nicht erkennbar ist, ob es sie gibt.
        $this->codeEmail = $this->email;
        $this->code = '';

        session([self::SESSION_KEY => [
            'email' => $this->email,
            'expires_at' => now()->addMinutes(MemberLogin::VALID_MINUTES)->getTimestamp(),
        ]]);

        $member = Member::query()
            ->where('active', 1)
            ->whereHas('emails', function ($query) {
                $query->where('email', $this->email);
            })
            ->first();

        /*
         * Keine Information darüber preisgeben,
         * ob die Adresse tatsächlich existiert.
         */
        if (! $member) {
            $this->statusMessage =
                'Wenn diese E-Mail-Adresse bei uns hinterlegt ist, wurde eine E-Mail mit Link und Code versendet.';

            return;
        }

        ['token' => $token, 'code' => $code] = $memberLogin->issue($member, $this->email);

        $mail = new MemberMagicLoginMail(
            member: $member,
            token: $token,
            code: $code,
        );

        $rawMessage = null;

        $mail->withSymfonyMessage(
            function ($message) use (&$rawMessage) {
                $rawMessage = $message->toString();
            }
        );

        Mail::to($this->email)->send($mail);

        if ($rawMessage) {
            try {
                app(ImapSentMailService::class)->append(
                    $rawMessage
                );
            } catch (\Throwable $imapException) {

                \Log::warning(
                    'Login-Link wurde versendet, konnte aber nicht im IMAP-Gesendet-Ordner gespeichert werden.',
                    [
                        'memberID' => $member->memberID,
                        'error' => $imapException->getMessage(),
                    ]
                );
            }
        }

        $this->statusMessage =
            'Wenn diese E-Mail-Adresse bei uns hinterlegt ist, wurde eine E-Mail mit Link und Code versendet.';
    }

    public function render()
    {
        return view('livewire.member-auth.login')
            ->layout('layouts.member-auth', [
                'title' => 'Mitgliederbereich | VEMA',
            ]);
    }
}
