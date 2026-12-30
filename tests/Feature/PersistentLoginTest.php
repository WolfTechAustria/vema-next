<?php

use App\Http\Middleware\EnsureMemberProfileIsSelected;
use App\Livewire\MemberAuth\Login;
use App\Livewire\MemberPortal\Profile;
use App\Mail\MemberMagicLoginMail;
use App\Models\Member;
use App\Models\MemberAccount;
use App\Models\MemberEmail;
use App\Models\MemberLoginToken;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

function memberWithEmail(string $name = 'Anna', string $email = 'anna@example.test'): Member
{
    $member = Member::create(['gender' => 'w', 'name' => $name, 'surname' => 'Huber', 'active' => 1]);
    MemberEmail::create(['memberID' => $member->memberID, 'email' => $email]);

    return $member;
}

/**
 * Fordert die E-Mail an und liefert Link-Token und Code daraus.
 *
 * @return array{token: string, code: string}
 */
function requestedLogin(string $email = 'anna@example.test'): array
{
    Mail::fake();
    Livewire::test(Login::class)->set('email', $email)->call('requestLoginLink')->assertHasNoErrors();

    $mail = Mail::sent(MemberMagicLoginMail::class)->first();

    return ['token' => $mail->token, 'code' => $mail->code];
}

/**
 * Neuer Aufruf nach abgelaufener Sitzung: Nur Cookies bleiben übrig.
 *
 * @param  array<string, string>  $cookies
 */
function reopenApp(string $url, array $cookies): TestResponse
{
    session()->flush();
    Auth::forgetGuards();

    return test()->withCookies($cookies)->get($url);
}

function recallerCookie(TestResponse $response, string $guard): array
{
    $name = Auth::guard($guard)->getRecallerName();

    return [$name => $response->getCookie($name)->getValue()];
}

describe('members', function () {
    it('stay signed in after the session has expired', function () {
        memberWithEmail();
        $response = $this->get(route('member.magic-login', requestedLogin()['token']))->assertRedirect(route('member.profile'));
        $cookie = recallerCookie($response, 'member');

        $reopened = reopenApp(route('member.profile'), $cookie)->assertOk()->assertSee('Mein Profil');

        // Die Frist beginnt mit jeder Nutzung neu.
        $renewed = $reopened->getCookie(Auth::guard('member')->getRecallerName());
        expect($renewed->getExpiresTime())->toBeGreaterThan(now()->addDays(399)->getTimestamp());
    });

    it('sign in with the code while the link still works in the browser', function () {
        $member = memberWithEmail();
        $login = requestedLogin();

        // Nach dem Wechsel zum Postfach lädt die App neu und fragt weiter nach dem Code.
        Livewire::test(Login::class)
            ->assertSet('codeEmail', 'anna@example.test')
            ->set('code', substr($login['code'], 0, 3).' '.substr($login['code'], 3))
            ->call('loginWithCode')
            ->assertHasNoErrors()
            ->assertRedirect(route('member.profile'));

        expect(Auth::guard('member')->user()->memberID)->toBe($member->memberID)
            ->and(session('active_member_id'))->toBe($member->memberID);

        $this->get(route('member.magic-login', $login['token']))->assertRedirect(route('member.profile'));
    });

    it('can use a code only once', function () {
        memberWithEmail();
        $code = requestedLogin()['code'];

        Livewire::test(Login::class)->set('code', $code)->call('loginWithCode')->assertHasNoErrors();
        session(['member_login_email' => ['email' => 'anna@example.test', 'expires_at' => now()->addHour()->getTimestamp()]]);
        Livewire::test(Login::class)->set('code', $code)->call('loginWithCode')->assertHasErrors('code');
    });

    it('locks the code after five wrong attempts', function () {
        memberWithEmail();
        $code = requestedLogin()['code'];
        $wrong = $code === '000000' ? '111111' : '000000';

        $login = Livewire::test(Login::class);
        foreach (range(1, 5) as $attempt) {
            $login->set('code', $wrong)->call('loginWithCode')->assertHasErrors('code');
        }

        $login->set('code', $code)->call('loginWithCode')->assertHasErrors('code');
        expect(Auth::guard('member')->check())->toBeFalse();
    });

    it('limits wrong codes per address across several mails', function () {
        memberWithEmail();
        $code = requestedLogin()['code'];
        foreach (range(1, 10) as $attempt) {
            RateLimiter::hit('member-login-code:anna@example.test', 1800);
        }

        Livewire::test(Login::class)->set('code', $code)->call('loginWithCode')->assertHasErrors('code');
    });

    it('rejects expired codes', function () {
        memberWithEmail();
        $code = requestedLogin()['code'];
        MemberLoginToken::query()->update(['expires_at' => now()->subMinute()]);

        Livewire::test(Login::class)->set('code', $code)->call('loginWithCode')->assertHasErrors('code');
    });

    it('does not reveal unknown addresses', function () {
        Mail::fake();

        Livewire::test(Login::class)
            ->set('email', 'fremd@example.test')
            ->call('requestLoginLink')
            ->assertSee('Code aus der E-Mail')
            ->set('code', '123456')
            ->call('loginWithCode')
            ->assertHasErrors('code');

        Mail::assertNothingSent();
    });

    it('return to the last profile of a family', function () {
        memberWithEmail('Anna');
        $child = memberWithEmail('Ben');
        $cookie = recallerCookie($this->get(route('member.magic-login', requestedLogin()['token'])), 'member');

        reopenApp(route('member.profile'), $cookie)->assertRedirect(route('member.select-profile'));

        reopenApp(route('member.profile'), [...$cookie, EnsureMemberProfileIsSelected::PROFILE_COOKIE => (string) $child->memberID])->assertOk();
        expect(session('active_member_id'))->toBe($child->memberID);
    });

    it('never opens a foreign profile from the cookie', function () {
        $stranger = memberWithEmail('Fremd', 'fremd@example.test');
        memberWithEmail('Anna');
        memberWithEmail('Ben');
        $cookie = recallerCookie($this->get(route('member.magic-login', requestedLogin()['token'])), 'member');

        reopenApp(route('member.profile'), [...$cookie, EnsureMemberProfileIsSelected::PROFILE_COOKIE => (string) $stranger->memberID])
            ->assertRedirect(route('member.select-profile'));
    });

    it('lose access when they are no longer active', function () {
        $member = memberWithEmail();
        $cookie = recallerCookie($this->get(route('member.magic-login', requestedLogin()['token'])), 'member');
        $member->update(['active' => 0]);

        reopenApp(route('member.profile'), $cookie)->assertRedirect(route('member.login'));
        expect(Auth::guard('member')->check())->toBeFalse();
    });

    it('keep other devices when signing out, unless they ask for it', function () {
        memberWithEmail();
        $phone = recallerCookie($this->get(route('member.magic-login', requestedLogin()['token'])), 'member');

        $this->post(route('member.logout'))->assertRedirect(route('member.login'));
        reopenApp(route('member.profile'), $phone)->assertOk();

        Livewire::test(Profile::class)->call('logoutOtherDevices')->assertRedirect(route('member.profile'));
        $this->get(route('member.profile'))->assertOk();

        reopenApp(route('member.profile'), $phone)->assertRedirect(route('member.login'));
    });

    it('end open sessions elsewhere when signing out other devices', function () {
        memberWithEmail();
        $this->get(route('member.magic-login', requestedLogin()['token']));
        $this->get(route('member.profile'))->assertOk();

        MemberAccount::query()->update(['remember_token' => 'neu']);
        Auth::forgetGuards();

        $this->get(route('member.profile'))->assertRedirect(route('member.login'));
    });

    it('stay signed in after an admin looked at their portal', function () {
        $member = memberWithEmail();
        $phone = recallerCookie($this->get(route('member.magic-login', requestedLogin()['token'])), 'member');
        session()->flush();
        Auth::forgetGuards();

        $this->actingAs(User::factory()->admin()->create(), 'web');
        $this->post(route('members.impersonate', $member))->assertRedirect(route('member.profile'));
        $this->post(route('member.impersonation.stop'));

        reopenApp(route('member.profile'), $phone)->assertOk();
    });

    it('are sent to their own login page', function () {
        $this->get(route('member.events'))->assertRedirect(route('member.login'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    });
});

describe('staff', function () {
    beforeEach(function () {
        $this->user = User::factory()->admin()->create(['username' => 'eva', 'password' => Hash::make('geheimes-passwort')]);
        $this->login = fn (array $extra = []) => $this->post('/login', ['username' => 'eva', 'password' => 'geheimes-passwort', ...$extra]);
    });

    it('stay signed in for 30 days only when they ask for it', function () {
        $name = Auth::guard('web')->getRecallerName();
        expect(($this->login)()->getCookie($name))->toBeNull();

        $this->post(route('logout'));
        $response = ($this->login)(['remember' => '1']);

        expect($response->getCookie($name)->getExpiresTime())
            ->toBeGreaterThan(now()->addDays(29)->getTimestamp())
            ->toBeLessThan(now()->addDays(31)->getTimestamp());

        reopenApp(route('dashboard'), recallerCookie($response, 'web'))->assertOk();
    });

    it('must sign in again on every device after a password change', function () {
        $cookie = recallerCookie(($this->login)(['remember' => '1']), 'web');
        $this->get(route('dashboard'))->assertOk();

        $this->user->update(['password' => Hash::make('anderes-passwort')]);

        // Laufende Sitzung …
        Auth::forgetGuards();
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        // … und gespeicherte Anmeldung.
        reopenApp(route('dashboard'), $cookie)->assertRedirect(route('login'));
    });

    it('lose the stored login when they are disabled', function () {
        $cookie = recallerCookie(($this->login)(['remember' => '1']), 'web');
        $this->user->update(['enabled' => false]);

        reopenApp(route('dashboard'), $cookie)->assertRedirect(route('login'));
        reopenApp(route('dashboard'), $cookie)->assertRedirect(route('login'));
    });

    it('can open the member login while signed in', function () {
        ($this->login)();

        $this->get(route('member.login'))->assertOk();
    });
});
