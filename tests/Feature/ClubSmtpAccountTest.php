<?php

use App\Livewire\Admin\Settings\Documents;
use App\Mail\StaffPasswordResetMail;
use App\Models\Setting;
use App\Models\User;
use App\Services\ImapSentMailService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

beforeEach(function () {
    $this->mock(ImapSentMailService::class)->shouldReceive('append');

    $this->useClubServer = function (): void {
        // Auf diesem Rechner nimmt unter Port 465 niemand Mails an.
        Setting::current()->update([
            'name' => 'SV Musterdorf',
            'mail_from_address' => 'obmann@musterdorf.at',
            'smtp_host' => '127.0.0.1',
            'smtp_port' => 465,
            'smtp_username' => 'obmann@musterdorf.at',
            'smtp_password' => 'geheim',
        ]);
    };
});

describe('sending', function () {
    it('uses the server of the installation without an own account', function () {
        app('mail.manager');

        expect(config('mail.default'))->toBe('array');
    });

    it('sends through the encrypted server of the club', function () {
        ($this->useClubServer)();
        app('mail.manager');

        expect(config('mail.default'))->toBe('club')
            ->and((string) Mail::mailer()->getSymfonyTransport())->toBe('club+smtps://127.0.0.1')
            ->and(config('mail.mailers.club.smtp'))->toMatchArray(['username' => 'obmann@musterdorf.at', 'password' => 'geheim', 'require_tls' => true]);
    });

    it('reports a broken club server instead of sending member mails elsewhere', function () {
        ($this->useClubServer)();

        expect(fn () => Mail::raw('Hallo', fn ($message) => $message->to('mitglied@example.com')))
            ->toThrow(TransportExceptionInterface::class)
            ->and(app('mail.manager')->mailer('array')->getSymfonyTransport()->messages())->toBeEmpty();
    });

    it('still delivers password mails when the club server is broken', function () {
        config(['mail.from.address' => 'server@example.com']);
        ($this->useClubServer)();

        Mail::to('admin@example.com')->send(new StaffPasswordResetMail(User::factory()->create(), 'https://example.com/reset'));

        $message = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();

        expect($message->getFrom()[0]->getAddress())->toBe('server@example.com')
            ->and($message->getReplyTo()[0]->getAddress())->toBe('obmann@musterdorf.at')
            ->and($message->getTo()[0]->getAddress())->toBe('admin@example.com');
    });
});

describe('settings', function () {
    beforeEach(function () {
        Role::findOrCreate('admin');
        $this->admin = User::factory()->create()->assignRole('admin');
    });

    it('stores the account with an encrypted password', function () {
        Livewire::actingAs($this->admin)->test(Documents::class)
            ->set('mail_from_address', 'obmann@musterdorf.at')
            ->set('smtp_host', ' mail.musterdorf.at ')
            ->set('smtp_port', '587')
            ->set('smtp_username', 'obmann@musterdorf.at')
            ->set('smtp_password', 'geheim')
            ->call('saveMail')
            ->assertHasNoErrors()
            ->assertSet('smtp_password', '');

        expect(Setting::current()->only(['smtp_host', 'smtp_port', 'smtp_password']))
            ->toBe(['smtp_host' => 'mail.musterdorf.at', 'smtp_port' => 587, 'smtp_password' => 'geheim'])
            ->and(DB::table('tb_settings')->value('smtp_password'))->not->toContain('geheim');
    });

    it('needs sender, user and password for an own server', function () {
        Livewire::actingAs($this->admin)->test(Documents::class)
            ->set('smtp_host', 'mail.musterdorf.at')
            ->call('saveMail')
            ->assertHasErrors(['mail_from_address', 'smtp_username', 'smtp_password']);
    });

    it('asks for the password again when the server changes', function () {
        ($this->useClubServer)();

        Livewire::actingAs($this->admin)->test(Documents::class)
            ->set('mail_from_name', 'Der Obmann')
            ->call('saveMail')
            ->assertHasNoErrors()
            ->set('smtp_host', 'mail.fremd.at')
            ->call('saveMail')
            ->assertHasErrors('smtp_password');

        expect(Setting::current()->smtp_password)->toBe('geheim');
    });

    it('shows why a test mail failed', function () {
        ($this->useClubServer)();

        Livewire::actingAs($this->admin)->test(Documents::class)
            ->call('sendTestMail')
            ->assertSee('Testmail konnte nicht verschickt werden');
    });
});
