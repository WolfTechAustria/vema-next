<?php

namespace App\Http\Controllers;

use App\Models\MemberLoginToken;
use App\Services\ActivityLogger;
use App\Services\MemberLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MemberAuthController extends Controller
{
    public function magicLogin(string $token, MemberLogin $memberLogin): RedirectResponse
    {
        $tokenHash = hash('sha256', $token);

        $loginToken = MemberLoginToken::query()
            ->where('token_hash', $tokenHash)
            ->whereNull('used_at')
            ->first();

        if (! $loginToken) {
            ActivityLogger::log(
                'member.login_failed',
                'Anmeldeversuch mit ungültigem oder bereits verwendetem Login-Link.'
            );
        }

        abort_if($loginToken === null, 403, 'Ungültiger oder bereits verwendeter Login-Link.');

        if ($loginToken->isExpired()) {
            ActivityLogger::log(
                'member.login_failed',
                'Anmeldeversuch mit abgelaufenem Login-Link für "'.$loginToken->email.'".'
            );
        }

        abort_if(
            $loginToken->isExpired(),
            403,
            'Dieser Login-Link ist abgelaufen.'
        );

        $target = $memberLogin->complete($loginToken->email);

        $loginToken->update([
            'used_at' => now(),
        ]);

        return redirect()->to($target);
    }

    public function logout(Request $request): RedirectResponse
    {
        $account = Auth::guard('member')->user();

        if ($account) {
            ActivityLogger::log(
                'member.logout',
                'Mitglied "'.$account->email.'" hat sich im Mitgliederbereich abgemeldet.',
                'MemberAccount',
                $account->accountID
            );
        }

        // Andere Geräte des Mitglieds bleiben angemeldet.
        Auth::guard('member')->logoutCurrentDevice();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('member.login');
    }
}
