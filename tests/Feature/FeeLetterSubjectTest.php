<?php

use App\Livewire\MembershipFees\Index as MembershipFeesIndex;
use App\Livewire\Templates\Index as TemplatesIndex;
use App\Mail\MembershipFeePrescriptionMail;
use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\MemberEmail;
use App\Models\MembershipFeeEntry;
use App\Models\MembershipFeePrescription;
use App\Models\MembershipFeeYear;
use App\Models\Setting;
use App\Models\Template;
use App\Models\User;
use App\Services\ImapSentMailService;
use App\Services\TemplateRendererService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());

    $year = MembershipFeeYear::create(['year' => 2026, 'name' => 'Beitrag 2026', 'default_amount' => 30, 'active' => true]);
    $member = Member::create(['gender' => 'm', 'name' => 'Max', 'surname' => 'Muster', 'active' => 1]);
    MemberEmail::create(['memberID' => $member->memberID, 'email' => 'max@example.com']);

    $this->entry = MembershipFeeEntry::create(['yearID' => $year->yearID, 'memberID' => $member->memberID, 'amount' => 30, 'status' => 'open']);
    $this->prescription = Template::query()->where('key', Template::FEE_PRESCRIPTION)->sole();
    $this->reminder = Template::query()->where('key', Template::FEE_REMINDER)->sole();
});

/**
 * Derselbe Brief als einzelnes PDF und als Seite im Sammel-PDF.
 *
 * @return array<string, string>
 */
function feeLetterHtml(Template $template, MembershipFeeEntry $entry, ?int $reminderLevel = null): array
{
    $page = [
        'entry' => $entry,
        'member' => $entry->member,
        'year' => $entry->year,
        'amount' => 30,
        'email' => null,
        'body' => '<p>Brieftext</p>',
        'reminderLevel' => $reminderLevel,
    ];

    return [
        'single' => view('pdf.membership-fee-prescription', [...$page, 'template' => $template])->render(),
        'batch' => view('pdf.membership-fee-prescriptions-batch', ['pages' => [$page], 'template' => $template])->render(),
    ];
}

it('prints the subject of the template instead of fixed texts', function () {
    $this->prescription->update(['subject' => 'Beitrag {{year}} für {{full_name}}']);

    foreach (feeLetterHtml($this->prescription, $this->entry) as $html) {
        expect($html)->toContain('Beitrag 2026 für Max Muster')
            ->not->toContain('Betrifft:')
            ->not->toContain('Geschätztes Mitglied');
    }
});

it('prints the reminder level in the subject of reminders', function () {
    foreach (feeLetterHtml($this->reminder, $this->entry, 2) as $html) {
        expect($html)->toContain('2. Erinnerung Mitgliedsbeitrag 2026');
    }
});

it('falls back to the usual subject when the template has none', function () {
    $this->prescription->update(['subject' => null]);
    $this->reminder->update(['subject' => '']);

    $renderer = app(TemplateRendererService::class);

    expect($renderer->membershipFeeSubject($this->prescription, $this->entry))->toBe('Mitgliedsbeitrag 2026')
        ->and($renderer->membershipFeeSubject($this->reminder, $this->entry, 3))->toBe('3. Erinnerung Mitgliedsbeitrag 2026');
});

it('saves how the subject looks and applies it to the letter', function () {
    Livewire::test(TemplatesIndex::class)
        ->set('selectedTemplateID', $this->prescription->templateID)
        ->assertSee('Darstellung des Betreffs im Brief')
        ->set('subjectStyle', ['show' => true, 'size' => 14, 'bold' => false, 'italic' => true, 'underline' => false, 'color' => '#0055AA', 'align' => 'right'])
        ->call('save')
        ->assertHasNoErrors();

    foreach (feeLetterHtml($this->prescription->fresh(), $this->entry) as $html) {
        expect($html)->toContain('font-size: 14pt; font-weight: normal; font-style: italic; text-decoration: none; color: #0055aa; text-align: right;');
    }

    expect($this->reminder->fresh()->subject_style)->toBeNull()
        ->and(ActivityLog::query()->where('action', 'template.updated')->sole()->changes)->toBe([[
            'field' => 'Darstellung des Betreffs',
            'old' => '9 pt, fett, unterstrichen, #d00000, zentriert',
            'new' => '14 pt, kursiv, #0055aa, rechts',
            'masked' => false,
        ]]);
});

it('rejects styles that are not offered', function (string $field, mixed $value) {
    Livewire::test(TemplatesIndex::class)
        ->set('selectedTemplateID', $this->prescription->templateID)
        ->set('subjectStyle.'.$field, $value)
        ->call('save')
        ->assertHasErrors('subjectStyle.'.$field);

    expect($this->prescription->fresh()->subject_style)->toBeNull();
})->with([
    'size' => ['size', 200],
    'color' => ['color', 'red; position: fixed'],
    'alignment' => ['align', 'justify'],
]);

it('offers the settings only for fee letters', function () {
    $welcome = Template::query()->where('key', Template::MEMBER_WELCOME)->sole();

    Livewire::test(TemplatesIndex::class)
        ->set('selectedTemplateID', $welcome->templateID)
        ->assertDontSee('Darstellung des Betreffs im Brief')
        ->call('save')
        ->assertHasNoErrors();

    expect($welcome->fresh()->subject_style)->toBeNull();
});

it('uses the template subject for the email even when the letter hides it', function () {
    Mail::fake();
    Storage::fake('local');
    $this->mock(ImapSentMailService::class)->shouldReceive('append');

    $this->prescription->update([
        'subject' => 'Dein Beitrag {{year}}, {{first_name}}',
        'subject_style' => [...Template::DEFAULT_SUBJECT_STYLE, 'show' => false],
    ]);

    foreach (feeLetterHtml($this->prescription, $this->entry) as $html) {
        expect($html)->not->toContain('Dein Beitrag 2026');
    }

    Livewire::test(MembershipFeesIndex::class)->set('selectedEntries', [$this->entry->entryID])->call('sendSelectedByEmail');

    Mail::assertSent(MembershipFeePrescriptionMail::class, fn (MembershipFeePrescriptionMail $mail) => $mail->hasSubject('Dein Beitrag 2026, Max'));
});

it('archives every posted letter completely with its own member', function (string $body, int $pagesPerLetter) {
    Storage::fake('local');

    $other = Member::create(['gender' => 'w', 'name' => 'Eva', 'surname' => 'Zweite', 'active' => 1]);
    $second = MembershipFeeEntry::create(['yearID' => $this->entry->yearID, 'memberID' => $other->memberID, 'amount' => 30, 'status' => 'open']);
    $this->prescription->update(['body_html' => $body]);

    $this->get(route('membership-fees.prescriptions.selected', ['entries' => $this->entry->entryID.','.$second->entryID, 'post' => 1]))->assertOk();

    $archived = MembershipFeePrescription::query()->get();

    expect($archived)->toHaveCount(2);

    foreach ($archived as $letter) {
        $pages = (new Fpdi)->setSourceFile(StreamReader::createByString(Storage::disk('local')->get($letter->file_path)));

        expect($pages)->toBe($pagesPerLetter);
    }
})->with([
    'one page' => ['<p>Kurzer Brief</p>', 1],
    'two pages' => [str_repeat('<p>Ein sehr langer Brief.</p>', 50), 2],
]);

it('places the date as chosen in the template', function () {
    foreach (feeLetterHtml($this->prescription, $this->entry) as $html) {
        expect($html)->toMatch('/text-align: right;">\s*'.preg_quote(Setting::current()->letterDateLine(), '/').'/');
    }

    Livewire::test(TemplatesIndex::class)
        ->set('selectedTemplateID', $this->prescription->templateID)
        ->assertSet('dateAlign', 'right')
        ->set('dateAlign', 'oben')
        ->call('save')
        ->assertHasErrors('dateAlign')
        ->set('dateAlign', 'center')
        ->call('save')
        ->assertHasNoErrors();

    foreach (feeLetterHtml($this->prescription->fresh(), $this->entry) as $html) {
        expect($html)->toMatch('/text-align: center;">\s*'.preg_quote(Setting::current()->letterDateLine(), '/').'/');
    }
});
