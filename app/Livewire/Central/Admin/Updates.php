<?php

namespace App\Livewire\Central\Admin;

use App\Enums\PlatformUpdateStatus;
use App\Models\PlatformAdmin;
use App\Models\PlatformUpdate;
use App\Models\TenantActivity;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Http\MaintenanceModeBypassCookie;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * Updates suchen, ankündigen und einspielen. Hier entsteht nur der Auftrag;
 * ausgeführt wird er vom Scheduler (php artisan vema:update --pending).
 */
class Updates extends Component
{
    public string $when = 'soon';

    public string $time = '';

    public string $password = '';

    public function check(): void
    {
        if ($this->isBusy()) {
            return;
        }

        PlatformUpdate::query()->create([
            'kind' => PlatformUpdate::CHECK,
            'status' => PlatformUpdateStatus::Pending,
            'platform_admin_id' => $this->admin()->id,
            'scheduled_for' => now(),
        ]);
    }

    public function install(): void
    {
        $this->validate([
            'when' => ['required', 'in:now,soon,time'],
            'time' => ['required_if:when,time', 'nullable', 'date', 'after:now', 'before:'.now()->addWeek()->toDateTimeString()],
        ], [
            'time.required_if' => 'Bitte einen Zeitpunkt wählen.',
            'time.after' => 'Der Zeitpunkt muss in der Zukunft liegen.',
            'time.before' => 'Der Zeitpunkt darf höchstens eine Woche entfernt sein.',
        ]);

        if (! $this->confirmPassword()) {
            return;
        }

        if ($this->isBusy()) {
            $this->addError('password', 'Es ist schon ein Auftrag offen.');

            return;
        }

        $this->createInstallation(match ($this->when) {
            'now' => now(),
            'time' => Carbon::parse($this->time),
            default => now()->addMinutes(10),
        }, forced: false);

        $this->reset('when', 'time');
    }

    /**
     * Nach einem Fehlschlag alle Schritte sofort nochmals ausführen. Der Zugang
     * bleibt derselbe, weil die Wartungsseite bis dahin noch aktiv ist.
     */
    public function retry(): void
    {
        if ($this->confirmPassword() && ! $this->isBusy()) {
            $failed = PlatformUpdate::query()->where('kind', PlatformUpdate::INSTALL)->whereNotNull('started_at')->latest('id')->first();

            $this->createInstallation(now(), forced: true, secret: $failed?->secret);
        }
    }

    public function cancel(int $updateId): void
    {
        PlatformUpdate::query()
            ->whereKey($updateId)
            ->where('status', PlatformUpdateStatus::Pending)
            ->update(['status' => PlatformUpdateStatus::Canceled, 'finished_at' => now()]);
    }

    /**
     * Notausgang nach einem fehlgeschlagenen Update.
     */
    public function endMaintenance(): void
    {
        if ($this->isBusy() || ! $this->confirmPassword()) {
            return;
        }

        Artisan::call('up');

        Log::warning('Wartungsmodus im Plattform-Admin beendet.', ['platform_admin_id' => $this->admin()->id]);
        session()->flash('success', 'Der Wartungsmodus ist beendet.');
    }

    private function createInstallation(CarbonInterface $scheduledFor, bool $forced, ?string $secret = null): void
    {
        PlatformUpdate::query()->create([
            'kind' => PlatformUpdate::INSTALL,
            'status' => PlatformUpdateStatus::Pending,
            'platform_admin_id' => $this->admin()->id,
            'scheduled_for' => $scheduledFor,
            'forced' => $forced,
            'secret' => $secret ?? Str::random(40),
        ]);
    }

    private function confirmPassword(): bool
    {
        $admin = $this->admin();
        $key = 'platform-update:'.$admin->id;
        $password = $this->password;

        $this->reset('password');

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('password', 'Zu viele Versuche. Bitte warte eine Minute.');

            return false;
        }

        if (! Hash::check($password, $admin->password)) {
            RateLimiter::hit($key);
            $this->addError('password', 'Das Passwort ist falsch.');

            return false;
        }

        RateLimiter::clear($key);

        return true;
    }

    private function isBusy(): bool
    {
        return PlatformUpdate::query()->unfinished()->exists();
    }

    private function admin(): PlatformAdmin
    {
        /** @var PlatformAdmin $admin */
        $admin = auth('platform')->user();

        return $admin;
    }

    /**
     * Zugang trotz Wartungsseite, damit der Verlauf sichtbar bleibt. Gilt nur
     * in diesem Browser; ohne laufende Wartung ist das Cookie wirkungslos.
     */
    private function allowDuringMaintenance(?PlatformUpdate $installation): void
    {
        if ($installation?->secret && in_array($installation->status, [PlatformUpdateStatus::Pending, PlatformUpdateStatus::Running, PlatformUpdateStatus::Failed], true)) {
            Cookie::queue(MaintenanceModeBypassCookie::create($installation->secret));
        }
    }

    public function render(): View
    {
        $installation = PlatformUpdate::query()
            ->where('kind', PlatformUpdate::INSTALL)
            ->where('status', '!=', PlatformUpdateStatus::Canceled)
            ->latest('id')
            ->first();

        $this->allowDuringMaintenance($installation);

        return view('livewire.central.admin.updates', [
            'activeClubs' => TenantActivity::currentByClub(),
            'current' => PlatformUpdate::query()->unfinished()->oldest('id')->first(),
            'lastCheck' => PlatformUpdate::query()->where('kind', PlatformUpdate::CHECK)->whereNotNull('finished_at')->latest('id')->first(),
            'installation' => $installation,
            'history' => PlatformUpdate::query()->where('kind', PlatformUpdate::INSTALL)->latest('id')->limit(10)->get(),
            'inMaintenance' => app()->isDownForMaintenance(),
        ])->layout('layouts.platform-admin', [
            'title' => 'Updates | Plattform-Admin',
        ]);
    }
}
