<?php

namespace App\Http\Middleware;

use App\Http\Controllers\MemberImpersonationController;
use App\Models\Member;
use App\Models\MemberAccount;
use App\Services\PersistentLogin;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mitglieder bleiben dauerhaft angemeldet, die Sitzung mit dem gewählten
 * Profil läuft aber ab. Hier wird das Profil wiederhergestellt – und wer kein
 * aktives Mitglied mehr ist, wird abgemeldet.
 */
class EnsureMemberProfileIsSelected
{
    /**
     * Zuletzt gewähltes Profil auf diesem Gerät (Familien mit gemeinsamer E-Mail).
     */
    public const PROFILE_COOKIE = 'member_profile';

    public function __construct(private PersistentLogin $persistentLogin) {}

    public function handle(Request $request, Closure $next): Response
    {
        $account = Auth::guard('member')->user();

        if (! $account instanceof MemberAccount || $request->routeIs('member.logout', 'member.impersonation.stop')) {
            return $next($request);
        }

        if ($this->persistentLogin->isRevoked('member', $account)) {
            return $this->logout($request, 'Du wurdest auf diesem Gerät abgemeldet. Bitte melde dich erneut an.');
        }

        $memberIDs = Member::query()->withLoginEmail($account->email)->pluck('memberID');

        if ($memberIDs->isEmpty()) {
            return $this->logout($request, 'Für diese E-Mail-Adresse wurde kein aktives Mitglied gefunden.');
        }

        $this->persistentLogin->renew($request, 'member');

        if (! $memberIDs->contains($request->session()->get('active_member_id'))) {
            $lastMemberID = (int) $request->cookie(self::PROFILE_COOKIE);

            $memberID = $memberIDs->count() === 1
                ? $memberIDs->first()
                : $memberIDs->first(fn (int $memberID) => $memberID === $lastMemberID);

            if ($memberID === null) {
                $request->session()->forget('active_member_id');

                return $request->routeIs('member.select-profile')
                    ? $next($request)
                    : redirect()->route('member.select-profile');
            }

            $request->session()->put('active_member_id', $memberID);
        }

        return $next($request);
    }

    private function logout(Request $request, string $message): RedirectResponse
    {
        Auth::guard('member')->logoutCurrentDevice();

        $request->session()->forget(['active_member_id', MemberImpersonationController::SESSION_KEY]);
        $request->session()->regenerate();

        return redirect()->route('member.login')->with('error', $message);
    }
}
