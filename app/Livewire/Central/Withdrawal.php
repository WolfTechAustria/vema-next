<?php

namespace App\Livewire\Central;

use App\Mail\Central\ContractWithdrawalMail;
use App\Models\ContractWithdrawal;
use App\Models\Tenant;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

/**
 * Vertrag online widerrufen (§ 13a FAGG): ohne Anmeldung, Angaben und
 * Bestätigung in zwei Schritten, danach Eingangsbestätigung per E-Mail.
 */
class Withdrawal extends Component
{
    private const MAX_WITHDRAWALS_PER_HOUR = 10;

    #[Url(as: 'verein')]
    public string $club = '';

    public string $name = '';

    public string $email = '';

    public string $contract = '';

    public bool $isConfirming = false;

    public ?string $receivedAt = null;

    public bool $isConfirmationMailed = false;

    /**
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc,filter', 'max:150'],
            'club' => ['required', 'string', 'max:150'],
            'contract' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.required' => 'Bitte geben Sie Ihren Namen ein.',
            'email.required' => 'Bitte geben Sie Ihre E-Mail-Adresse ein.',
            'email.email' => 'Bitte geben Sie eine gültige E-Mail-Adresse ein.',
            'club.required' => 'Bitte geben Sie den Verein ein.',
            'contract.required' => 'Bitte geben Sie an, welchen Vertrag Sie widerrufen.',
        ];
    }

    public function review(): void
    {
        $this->validate();
        $this->isConfirming = true;
    }

    public function edit(): void
    {
        $this->isConfirming = false;
    }

    public function confirm(): void
    {
        if (! $this->isConfirming || $this->receivedAt !== null) {
            return;
        }

        $validated = $this->validate();
        $throttleKey = 'contract-withdrawal:'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_WITHDRAWALS_PER_HOUR)) {
            $this->addError('confirm', 'Es wurden gerade zu viele Widerrufe gesendet. Bitte schreiben Sie uns stattdessen eine E-Mail an office@wolftech.at.');

            return;
        }

        RateLimiter::hit($throttleKey, 3600);

        $withdrawal = ContractWithdrawal::create([
            ...$validated,
            'tenant_id' => $this->matchingTenant()?->id,
            'received_at' => now(),
        ]);

        $this->receivedAt = $withdrawal->received_at->format('d.m.Y, H:i');
        $this->isConfirmationMailed = $this->mail($withdrawal->email, new ContractWithdrawalMail($withdrawal));
        $this->mail(
            config('tenancy.platform_admin_email') ?: config('billing.notification_email'),
            new ContractWithdrawalMail($withdrawal, forOperator: true),
        );
    }

    /**
     * Nur als Hilfe für den Betreiber; hier wird nie verraten, ob es den Verein gibt.
     */
    private function matchingTenant(): ?Tenant
    {
        $club = trim($this->club);
        $address = Str::before(preg_replace('#^https?://#', '', Str::lower($club)), '/');
        $slug = Str::before($address, '.'.Str::lower(config('tenancy.tenant_domain')));

        $matches = Tenant::query()->where('slug', $slug)->orWhere('name', $club)->limit(2)->get();

        return $matches->count() === 1 ? $matches->first() : null;
    }

    /**
     * Der Widerruf ist gespeichert und gilt auch, wenn der Versand scheitert.
     */
    private function mail(?string $recipient, ContractWithdrawalMail $mail): bool
    {
        if (blank($recipient)) {
            return false;
        }

        try {
            Mail::to($recipient)->send($mail);
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        return true;
    }

    public function render(): View
    {
        return view('livewire.central.withdrawal')
            ->layout('layouts.central', [
                'title' => 'Vertrag widerrufen | VEMA',
            ]);
    }
}
