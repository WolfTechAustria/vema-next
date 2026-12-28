<?php

use App\Enums\CircularStatus;
use App\Livewire\Circulars\Index;
use App\Models\ActivityLog;
use App\Models\Circular;
use App\Models\CircularAttachment;
use App\Models\CircularRecipient;
use App\Models\ExternalContact;
use App\Models\Member;
use App\Models\MemberEmail;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * Versendete Rundschreiben: Ansicht, Kopie und Bearbeiten nur mit
 * Bestätigung. Der Versandstand der Empfänger darf nie verloren gehen.
 */

beforeEach(function () {
    Storage::fake('local');
    $this->actingAs(User::factory()->admin()->create());

    $this->circular = Circular::create([
        'title' => 'Einladung JHV',
        'subject' => 'Jahreshauptversammlung',
        'body_html' => '<p>{{salutation}} {{first_name}}, herzlich willkommen.</p>',
        'status' => 'draft',
    ]);

    $this->anna = Member::create(['gender' => 'w', 'name' => 'Anna', 'surname' => 'Huber', 'active' => 1]);
    $this->max = Member::create(['gender' => 'm', 'name' => 'Max', 'surname' => 'Berger', 'active' => 1]);
    $this->eva = Member::create(['gender' => 'w', 'name' => 'Eva', 'surname' => 'Christ', 'active' => 1]);
});

function circularRecipientFor(Circular $circular, Member $member, bool $sent = false, ?string $email = null): CircularRecipient
{
    return CircularRecipient::create([
        'circularID' => $circular->circularID,
        'memberID' => $member->memberID,
        'delivery_method' => $email ? 'email' : 'post',
        'email' => $email,
        'sent_at' => $sent ? '2026-12-01 10:00:00' : null,
    ]);
}

describe('partially sent', function () {
    beforeEach(function () {
        $this->sent = circularRecipientFor($this->circular, $this->anna, sent: true);
        $this->open = circularRecipientFor($this->circular, $this->max);
    });

    it('changes only open recipients and never the content', function () {
        Livewire::test(Index::class)
            ->call('editCircular', $this->circular->circularID)
            ->set('title', 'Anderer Titel')
            ->set('bodyHtml', '<p>Anderer Text</p>')
            ->set('selectedRecipients', [(string) $this->eva->memberID])
            ->call('createCircular')
            ->assertHasNoErrors();

        $circular = $this->circular->fresh();

        expect($circular->title)->toBe('Einladung JHV')
            ->and($circular->body_html)->toContain('herzlich willkommen')
            ->and($circular->recipients->pluck('memberID')->sort()->values()->all())->toBe([$this->anna->memberID, $this->eva->memberID])
            ->and($this->sent->fresh()->sent_at->format('Y-m-d H:i'))->toBe('2026-12-01 10:00')
            ->and($circular->deliveryStatus())->toBe(CircularStatus::PartiallySent);
    });

    it('counts as sent once the last open recipient is removed', function () {
        Livewire::test(Index::class)
            ->call('editCircular', $this->circular->circularID)
            ->call('clearRecipientSelection')
            ->call('createCircular');

        expect($this->circular->fresh()->status)->toBe('sent')
            ->and($this->circular->recipients()->count())->toBe(1);
    });

    it('keeps the attachments locked', function () {
        $attachment = CircularAttachment::create(['circularID' => $this->circular->circularID, 'file_name' => 'a.pdf', 'file_path' => 'circulars/a.pdf']);

        Livewire::test(Index::class)
            ->call('editCircular', $this->circular->circularID)
            ->call('removeExistingAttachment', $attachment->attachmentID)
            ->assertHasErrors('editing');

        expect($attachment->fresh())->not->toBeNull();
    });
});

it('refuses to save a draft that was sent in the meantime', function () {
    $recipient = circularRecipientFor($this->circular, $this->anna);

    $component = Livewire::test(Index::class)->call('editCircular', $this->circular->circularID);
    $recipient->update(['sent_at' => now()]);

    $component->set('bodyHtml', '<p>Neu</p>')->call('createCircular')->assertHasErrors('editing');

    expect($this->circular->fresh()->body_html)->not->toContain('Neu');
});

describe('sent', function () {
    beforeEach(function () {
        $this->recipient = circularRecipientFor($this->circular, $this->anna, sent: true);
        $this->circular->update(['status' => 'sent', 'sent_at' => '2026-12-01 10:00:00']);
    });

    it('opens the view instead of the editor without confirmation', function () {
        Livewire::test(Index::class)
            ->call('editCircular', $this->circular->circularID)
            ->assertSet('showCreateDialog', false)
            ->assertSet('showPreview', true);
    });

    it('keeps the delivery state when edited after confirmation', function () {
        Livewire::test(Index::class)
            ->call('editCircular', $this->circular->circularID, true)
            ->set('bodyHtml', '<p>Korrigiert</p>')
            ->call('createCircular')
            ->assertHasNoErrors();

        expect($this->circular->fresh()->body_html)->toBe('<p>Korrigiert</p>')
            ->and($this->recipient->fresh()->sent_at)->not->toBeNull()
            ->and($this->circular->fresh()->deliveryStatus())->toBe(CircularStatus::Sent)
            ->and(ActivityLog::query()->where('action', 'circular.updated')->sole()->description)->toContain('nach dem Versand geändert');
    });

    it('copies text and attachments into a new draft without recipients', function () {
        Storage::disk('local')->put('circulars/1/plan.pdf', 'PDF');
        CircularAttachment::create(['circularID' => $this->circular->circularID, 'file_name' => 'Plan.pdf', 'file_path' => 'circulars/1/plan.pdf']);

        Livewire::test(Index::class)
            ->call('copyCircular', $this->circular->circularID)
            ->call('createCircular')
            ->assertHasNoErrors();

        $copy = Circular::query()->latest('circularID')->first();
        $attachment = $copy->attachments->sole();

        expect($copy->title)->toBe('Einladung JHV (Kopie)')
            ->and($copy->deliveryStatus())->toBe(CircularStatus::Draft)
            ->and($copy->recipients)->toBeEmpty()
            ->and($attachment->file_name)->toBe('Plan.pdf')
            ->and($attachment->file_path)->not->toBe('circulars/1/plan.pdf');

        Storage::disk('local')->assertExists([$attachment->file_path, 'circulars/1/plan.pdf']);
    });

    it('leaves the original attachment alone when it is removed from a copy', function () {
        $attachment = CircularAttachment::create(['circularID' => $this->circular->circularID, 'file_name' => 'Plan.pdf', 'file_path' => 'circulars/1/plan.pdf']);

        Livewire::test(Index::class)
            ->call('copyCircular', $this->circular->circularID)
            ->call('removeExistingAttachment', $attachment->attachmentID)
            ->assertSet('existingAttachments', []);

        expect($attachment->fresh())->not->toBeNull();
    });
});

it('starts a new circular after an edit was cancelled', function () {
    Livewire::test(Index::class)
        ->call('editCircular', $this->circular->circularID)
        ->call('closeDialog')
        ->call('openCreateDialog')
        ->set('title', 'Neu')
        ->call('createCircular');

    expect($this->circular->fresh()->title)->toBe('Einladung JHV')
        ->and(Circular::query()->count())->toBe(2);
});

describe('preview', function () {
    it('shows the shared e-mail of a saved circular', function () {
        circularRecipientFor($this->circular, $this->anna, email: 'familie@example.com');
        circularRecipientFor($this->circular, $this->max, email: 'Familie@example.com');

        Livewire::test(Index::class)
            ->call('openPreview', $this->circular->circularID)
            ->call('selectPreviewRecipient', 'm'.$this->anna->memberID)
            ->assertSee('Eine gemeinsame E-Mail an')
            ->assertSeeHtml('herzlich willkommen')
            ->assertSee('Liebe Anna');
    });

    it('shows unsaved content as e-mail and as letter without saving it', function () {
        MemberEmail::create(['memberID' => $this->anna->memberID, 'email' => 'anna@example.com']);

        Livewire::test(Index::class)
            ->call('openCreateDialog')
            ->set('title', 'Probe')
            ->set('bodyHtml', '<p>{{salutation}} {{first_name}} Probetext {{amount}}</p>')
            ->set('selectedRecipients', [(string) $this->anna->memberID])
            ->call('openPreview')
            ->assertSee('Liebe Anna Probetext')
            ->assertSee('Diese Platzhalter werden nicht ersetzt')
            ->set('previewMode', 'post')
            ->assertSee('Brief-Vorschau');

        expect(Circular::query()->count())->toBe(1);

        $this->get(route('circulars.letter-preview', $this->anna))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    });

    it('opens the letter for recipients without e-mail and the e-mail for contacts', function () {
        circularRecipientFor($this->circular, $this->max);
        $contact = ExternalContact::create(['name' => 'Karl', 'surname' => 'Extern', 'email' => 'karl@example.com', 'active' => true]);
        CircularRecipient::create(['circularID' => $this->circular->circularID, 'externalContactID' => $contact->externalContactID, 'delivery_method' => 'email', 'email' => $contact->email]);

        Livewire::test(Index::class)
            ->call('openPreview', $this->circular->circularID)
            ->call('selectPreviewRecipient', 'm'.$this->max->memberID)
            ->assertSee('Brief-Vorschau')
            ->call('selectPreviewRecipient', 'c'.$contact->externalContactID)
            ->assertSee('Guten Tag Karl')
            ->assertDontSee('Brief (PDF)');
    });
});

it('offers the placeholders in the editor', function () {
    Livewire::test(Index::class)
        ->call('openCreateDialog')
        ->assertSee('Platzhalter einfügen')
        ->assertSee('Anrede + Vorname');
});
