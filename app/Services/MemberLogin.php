<?php

namespace App\Services;

use App\Http\Controllers\MemberImpersonationController;
use App\Models\Member;
use App\Models\MemberAccount;
use App\Models\MemberLoginToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Passwortlose Anmeldung im Mitgliederbereich mit Link oder Code. Der Code
 * ist für die App am Home-Bildschirm: Am iPhone teilt sie ihre Anmeldung nicht
 * mit Safari, wo der Link aufgeht. Link und Code gelten daher unabhängig.
 */
class MemberLogin
{
    public const VALID_MINUTES = 30;

    private const MAX_CODE_ATTEMPTS = 5;

    /**
     * Falsche Codes je E-Mail-Adresse in 30 Minuten, auch über mehrere Codes.
     */
    private const MAX_FAILED_CODES = 10;

    /**
     * In der Datenbank landen nur Hashes, die Klartexte gehen per E-Mail raus.
     *
     * @return array{token: string, code: string}
     */
    public function issue(Member $member, string $email): array
    {
        MemberLoginToken::query()
            ->where('memberID', $member->memberID)
            ->whereNull('used_at')
            ->delete();

        $token = Str::random(64);
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        MemberLoginToken::create([
            'memberID' => $member->memberID,
            'email' => $email,
            'token_hash' => hash('sha256', $token),
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::VALID_MINUTES),
        ]);

        return ['token' => $token, 'code' => $code];
    }

    /**
     * Prüft den Code und verbraucht ihn bei Erfolg.
     */
    public function acceptsCode(string $email, string $code): bool
    {
        $throttleKey = 'member-login-code:'.Str::lower($email);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_FAILED_CODES)) {
            return false;
        }

        $loginToken = MemberLoginToken::query()
            ->where('email', $email)
            ->where('expires_at', '>', now())
            ->latest('tokenID')
            ->first();

        $isValid = $loginToken?->code_hash !== null
            && $loginToken->code_attempts < self::MAX_CODE_ATTEMPTS
            && Hash::check($code, $loginToken->code_hash);

        if (! $isValid) {
            $loginToken?->increment('code_attempts');
            RateLimiter::hit($throttleKey, self::VALID_MINUTES * 60);

            ActivityLogger::log('member.login_failed', 'Anmeldeversuch mit falschem oder abgelaufenem Code für "'.$email.'".');

            return false;
        }

        $loginToken->update(['code_hash' => null]);
        RateLimiter::clear($throttleKey);

        return true;
    }

    /**
     * Meldet das Konto dauerhaft an und liefert die Startseite.
     */
    public function complete(string $email): string
    {
        $members = Member::query()->withLoginEmail($email)->get();

        if ($members->isEmpty()) {
            ActivityLogger::log(
                'member.login_failed',
                'Anmeldung für "'.$email.'", aber kein aktives Mitglied gefunden.'
            );
        }

        abort_if(
            $members->isEmpty(),
            403,
            'Für diese E-Mail-Adresse wurde kein aktives Mitglied gefunden.'
        );

        $account = MemberAccount::firstOrCreate(
            ['email' => $email],
            ['memberID' => $members->first()->memberID, 'email_verified_at' => now()]
        );

        Auth::guard('member')->login($account, remember: true);

        session()->regenerate();
        session()->forget(['active_member_id', MemberImpersonationController::SESSION_KEY]);

        $account->update([
            'email_verified_at' => $account->email_verified_at ?? now(),
            'last_login_at' => now(),
        ]);

        ActivityLogger::log(
            'member.login',
            'Mitglied "'.$account->email.'" hat sich im Mitgliederbereich angemeldet.',
            'MemberAccount',
            $account->accountID
        );

        // Mehrere Mitglieder mit derselben E-Mail-Adresse wählen zuerst ihr Profil.
        if ($members->count() > 1) {
            return route('member.select-profile');
        }

        session()->put('active_member_id', $members->first()->memberID);

        return route('member.profile');
    }
}
