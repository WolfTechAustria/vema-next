<?php

namespace App\Services;

use App\Models\MemberAccount;
use App\Models\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

/**
 * Dauerhafte Anmeldung (Laravels „Remember me“): verlängert das Cookie bei
 * Nutzung und beendet laufende Sitzungen, sobald die Anmeldung widerrufen ist.
 */
class PersistentLogin
{
    private const RENEWED_KEY = 'persistent_login.renewed.';

    private const STATE_KEY = 'persistent_login.state.';

    /**
     * Cookie einmal täglich verlängern, damit die Frist ab der letzten Nutzung läuft.
     */
    public function renew(Request $request, string $guard): void
    {
        $sessionGuard = Auth::guard($guard);

        if (! $sessionGuard instanceof SessionGuard) {
            return;
        }

        $name = $sessionGuard->getRecallerName();
        $cookie = $request->cookie($name);
        $today = today()->toDateString();

        if (! is_string($cookie) || session()->get(self::RENEWED_KEY.$guard) === $today) {
            return;
        }

        Cookie::queue($name, $cookie, (int) config("auth.guards.{$guard}.remember"));

        session()->put(self::RENEWED_KEY.$guard, $today);
    }

    /**
     * Wurde das Passwort geändert bzw. auf allen Geräten abgemeldet, seit
     * diese Sitzung begonnen hat?
     */
    public function isRevoked(string $guard, User|MemberAccount $account): bool
    {
        $state = $this->state($account);

        if ($state === null) {
            return false;
        }

        $known = session()->get(self::STATE_KEY.$guard);

        // Neue Sitzung oder inzwischen ein anderes Konto: Stand übernehmen.
        if (! is_array($known) || $known['id'] !== $account->getKey()) {
            session()->put(self::STATE_KEY.$guard, ['id' => $account->getKey(), 'hash' => $state]);

            return false;
        }

        return ! hash_equals($known['hash'], $state);
    }

    /**
     * Meldet das Mitglied überall ab, nur dieses Gerät bleibt angemeldet.
     */
    public function logoutOtherDevices(MemberAccount $account): void
    {
        $account->forceFill(['remember_token' => null])->save();

        Auth::guard('member')->login($account, remember: true);

        session()->forget(self::STATE_KEY.'member');
        $this->isRevoked('member', $account);
    }

    private function state(User|MemberAccount $account): ?string
    {
        $secret = $account instanceof User ? $account->getAuthPassword() : $account->getRememberToken();

        return $secret === null || $secret === '' ? null : hash('sha256', $secret);
    }
}
