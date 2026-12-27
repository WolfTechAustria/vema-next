<?php

namespace App\Livewire\Admin\Settings;

use App\Http\Controllers\Auth\SupportLoginController;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DemoMode;
use App\Services\TenantDeletion;
use App\Services\TenantManager;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;
use Throwable;

/**
 * Verein samt aller Daten löschen (nur Plattformbetrieb), mit Frist zur
 * Wiederherstellung.
 */
class DeleteClub extends Component
{
    private const MAX_PASSWORD_ATTEMPTS = 5;

    public string $password = '';

    public string $confirmation = '';

    public function mount(): void
    {
        $this->tenant();
    }

    public function deleteClub(TenantDeletion $deletion): void
    {
        $user = $this->authorizedUser();
        $tenant = $this->tenant();

        $this->resetErrorBag();

        if (Str::lower(trim($this->confirmation)) !== $tenant->slug) {
            $this->addError('confirmation', 'Bitte gib zur Bestätigung genau „'.$tenant->slug.'“ ein.');

            return;
        }

        if (! $this->passwordIsCorrect($user, $tenant)) {
            return;
        }

        try {
            $deletion->request($tenant, $user);
        } catch (Throwable $exception) {
            report($exception);
            session()->flash('error', 'Die Löschung konnte nicht beantragt werden, es wurde nichts gelöscht. Bitte versuche es später noch einmal.');

            return;
        }

        // Zeigt ab jetzt nur noch den Hinweis auf die Löschung.
        $this->redirect(route('login'));
    }

    private function passwordIsCorrect(User $user, Tenant $tenant): bool
    {
        $throttleKey = 'delete-club:'.$tenant->id.':'.$user->id;
        $password = $this->password;
        $this->password = '';

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_PASSWORD_ATTEMPTS)) {
            $this->addError('password', 'Zu viele Fehlversuche. Bitte versuche es in einigen Minuten erneut.');

            return false;
        }

        if (! Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey, 300);
            $this->addError('password', 'Das Passwort ist falsch.');

            return false;
        }

        RateLimiter::clear($throttleKey);

        return true;
    }

    /**
     * Grund, warum hier gerade nicht gelöscht werden darf; sonst null.
     */
    private function lockedReason(): ?string
    {
        return match (true) {
            app(DemoMode::class)->isActive() => 'Im Testmodus kann der Verein nicht gelöscht werden. Bitte zuerst den Testmodus beenden.',
            session()->has(SupportLoginController::SESSION_KEY) => 'Bei einer Support-Anmeldung kann der Verein nicht gelöscht werden.',
            default => null,
        };
    }

    private function authorizedUser(): User
    {
        $user = auth()->guard('web')->user();

        abort_unless($user instanceof User && $user->hasRole('admin'), 403);
        abort_if($this->lockedReason() !== null, 403);

        return $user;
    }

    private function tenant(): Tenant
    {
        $tenant = app(TenantManager::class)->current();

        abort_if($tenant === null, 404);

        return $tenant;
    }

    public function render(): View
    {
        $tenant = $this->tenant();
        $graceDays = (int) config('tenancy.deletion_grace_days');

        return view('livewire.admin.settings.delete-club', [
            'tenant' => $tenant,
            'subscription' => $tenant->liveSubscription(),
            'lockedReason' => $this->lockedReason(),
            'graceDays' => $graceDays,
            'dueAt' => now()->addDays($graceDays),
        ])->layout('layouts.app', [
            'title' => 'Verein löschen | VEMA',
            'heading' => 'Einstellungen',
        ]);
    }
}
