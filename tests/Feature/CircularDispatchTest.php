<?php

use App\Enums\CircularStatus;
use App\Livewire\Circulars\Index as CircularsIndex;
use App\Models\ActivityLog;
use App\Models\Circular;
use App\Models\CircularRecipient;
use App\Models\Member;
use App\Models\User;
use App\Services\ImapSentMailService;
use App\Services\PushNotifier;
use Livewire\Livewire;

/*
 * Rundschreiben werden in kurzen Abschnitten mit Fortschrittsanzeige
 * verschickt, damit der Server einen großen Versand nicht abbricht.
 */

beforeEach(function () {
    $this->mock(ImapSentMailService::class)->shouldReceive('append')->byDefault();
    $this->actingAs(User::factory()->admin()->create());
    $this->circular = Circular::create(['title' => 'Einladung JHV', 'subject' => 'JHV', 'body_html' => '<p>Hallo {{first_name}}</p>', 'status' => 'draft']);
});

function dispatchRecipient(Circular $circular, string $firstName, ?string $email): CircularRecipient
{
    $member = Member::create(['gender' => 'm', 'name' => $firstName, 'surname' => 'Huber', 'active' => 1]);

    return CircularRecipient::create([
        'circularID' => $circular->circularID,
        'memberID' => $member->memberID,
        'delivery_method' => $email ? 'email' : 'post',
        'email' => $email,
    ]);
}

it('sends in steps, shows the progress and logs the dispatch once', function () {
    rejectingMailServer('zwei@example.com', secondsPerMail: 5);
    $first = dispatchRecipient($this->circular, 'Eins', 'eins@example.com');
    $rejected = dispatchRecipient($this->circular, 'Zwei', 'zwei@example.com');
    $last = dispatchRecipient($this->circular, 'Drei', 'drei@example.com');

    Livewire::test(CircularsIndex::class)
        ->call('sendEmails', $this->circular->circularID)
        ->assertSee('1 von 3 E-Mails erledigt')
        ->call('continueBulkSend')
        ->assertSee('2 von 3 E-Mails erledigt')
        ->assertSee('1 nicht versendet')
        ->call('continueBulkSend')
        ->assertSet('bulkSend', null)
        ->assertSee('Rundschreiben wurde an 2 Empfänger per E-Mail versendet.')
        ->assertSee('(E-Mail-Adresse abgelehnt)');

    expect($first->fresh()->sent_at)->not->toBeNull()
        ->and($last->fresh()->sent_at)->not->toBeNull()
        ->and($rejected->fresh()->sent_at)->toBeNull()
        ->and($this->circular->fresh()->deliveryStatus())->toBe(CircularStatus::PartiallySent)
        ->and(ActivityLog::query()->where('action', 'circular.emails_sent')->sole()->description)
        ->toBe('Rundschreiben „Einladung JHV“ wurde an 2 Empfänger per E-Mail versendet. 1 Empfänger konnten nicht erreicht werden.');
});

it('can be stopped and later continues with the rest', function () {
    rejectingMailServer(secondsPerMail: 5);
    $first = dispatchRecipient($this->circular, 'Eins', 'eins@example.com');
    $second = dispatchRecipient($this->circular, 'Zwei', 'zwei@example.com');

    Livewire::test(CircularsIndex::class)
        ->call('sendEmails', $this->circular->circularID)
        ->call('stopBulkSend')
        ->assertSet('bulkSend', null)
        ->assertSee('noch 1 E-Mail offen');

    $firstSentAt = $first->fresh()->sent_at;
    expect($second->fresh()->sent_at)->toBeNull();

    Livewire::test(CircularsIndex::class)
        ->call('sendEmails', $this->circular->circularID)
        ->assertSet('bulkSend', null);

    expect($second->fresh()->sent_at)->not->toBeNull()
        ->and($first->fresh()->sent_at->equalTo($firstSentAt))->toBeTrue()
        ->and($this->circular->fresh()->status)->toBe('sent');
});

it('does not send twice when a second window already sent the rest', function () {
    rejectingMailServer(secondsPerMail: 5);
    $this->mock(ImapSentMailService::class)->shouldReceive('append')->twice();
    dispatchRecipient($this->circular, 'Eins', 'eins@example.com');
    dispatchRecipient($this->circular, 'Zwei', 'zwei@example.com');

    $firstWindow = Livewire::test(CircularsIndex::class)->call('sendEmails', $this->circular->circularID);
    Livewire::test(CircularsIndex::class)->call('sendEmails', $this->circular->circularID)->assertSet('bulkSend', null);

    $firstWindow->call('continueBulkSend')->assertSet('bulkSend', null);
});

it('marks the recipient as sent before filing the copy', function () {
    rejectingMailServer();
    $recipient = dispatchRecipient($this->circular, 'Eins', 'eins@example.com');
    $sentAt = null;
    $this->mock(ImapSentMailService::class)->shouldReceive('append')->once()
        ->andReturnUsing(function () use ($recipient, &$sentAt) {
            $sentAt = $recipient->fresh()->sent_at;
        });

    Livewire::test(CircularsIndex::class)->call('sendEmails', $this->circular->circularID);

    expect($sentAt)->not->toBeNull();
});

it('notifies each member by push exactly once', function () {
    rejectingMailServer(secondsPerMail: 5);
    $recipients = [
        dispatchRecipient($this->circular, 'Eins', 'eins@example.com'),
        dispatchRecipient($this->circular, 'Zwei', 'zwei@example.com'),
    ];
    $notified = [];
    $this->mock(PushNotifier::class)->shouldReceive('toMembers')
        ->andReturnUsing(function (iterable $members) use (&$notified) {
            $notified = [...$notified, ...collect($members)->pluck('memberID')->all()];
        });

    Livewire::test(CircularsIndex::class)
        ->call('sendEmails', $this->circular->circularID)
        ->call('continueBulkSend');

    expect($notified)->toBe(array_column($recipients, 'memberID'));
});

it('stays open for postal recipients and reports when no mail is left to send', function () {
    rejectingMailServer();
    dispatchRecipient($this->circular, 'Eins', 'eins@example.com');
    dispatchRecipient($this->circular, 'Brief', null);

    Livewire::test(CircularsIndex::class)
        ->call('sendEmails', $this->circular->circularID)
        ->assertSee('Rundschreiben wurde an 1 Empfänger per E-Mail versendet.')
        ->call('sendEmails', $this->circular->circularID)
        ->assertSee('Keine noch offenen E-Mail-Empfänger vorhanden.');

    expect($this->circular->fresh()->status)->toBe('draft');
});
