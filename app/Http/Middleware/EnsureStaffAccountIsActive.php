<?php

namespace App\Http\Middleware;

use App\Services\DemoMode;
use App\Services\PersistentLogin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sperrt einen deaktivierten Benutzer sofort aus, statt erst beim nächsten
 * Login-Versuch — "enabled" wurde bisher nur in LoginController geprüft,
 * eine bereits laufende Sitzung eines gesperrten Benutzers blieb also
 * gültig, bis sie von selbst abläuft. Ebenso endet jede Sitzung, wenn das
 * Passwort auf einem anderen Gerät geändert wurde.
 */
class EnsureStaffAccountIsActive
{
    public function __construct(private PersistentLogin $persistentLogin, private DemoMode $demoMode) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if ($user && ! $user->enabled) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors(['username' => 'Dieser Benutzer wurde gesperrt.']);
        }

        // Die Test-Datenbank kann noch ein älteres Passwort enthalten.
        if ($user && ! $this->demoMode->isActive()) {
            if ($this->persistentLogin->isRevoked('web', $user)) {
                Auth::guard('web')->logoutCurrentDevice();

                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()
                    ->route('login')
                    ->withErrors(['username' => 'Das Passwort wurde geändert. Bitte melde dich erneut an.']);
            }

            $this->persistentLogin->renew($request, 'web');
        }

        return $next($request);
    }
}
