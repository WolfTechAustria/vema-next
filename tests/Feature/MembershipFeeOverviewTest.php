<?php

use App\Exports\MembershipFeesExport;
use App\Livewire\MembershipFees\Index as MembershipFeesIndex;
use App\Mail\BirthdayListMail;
use App\Mail\MembershipFeePrescriptionMail;
use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\MemberEmail;
use App\Models\MembershipFeeEntry;
use App\Models\MembershipFeePrescription;
use App\Models\MembershipFeeYear;
use App\Models\User;
use App\Services\ImapSentMailService;
use App\Services\MembershipFeeYearStatus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->travelTo('2026-06-15 10:00:00');
    $this->actingAs(User::factory()->admin()->create());
    $this->mock(ImapSentMailService::class)->shouldReceive('append');
    Storage::fake('local');

    $this->year = MembershipFeeYear::create([
        'year' => 2026,
        'name' => 'Mitgliedsbeitrag 2026',
        'default_amount' => 30,
        'due_date' => '2026-03-31',
        'active' => true,
        'first_reminder_after_days' => 14,
        'reminder_interval_days' => 21,
        'max_reminders' => 2,
    ]);
});

function overviewFee(string $surname, ?string $email = null, string $status = 'open', ?string $prescribedAt = null): MembershipFeeEntry
{
    $member = Member::create(['gender' => 'm', 'name' => 'Max', 'surname' => $surname, 'active' => 1]);

    if ($email) {
        MemberEmail::create(['memberID' => $member->memberID, 'email' => $email]);
    }

    $entry = MembershipFeeEntry::create([
        'yearID' => test()->year->yearID,
        'memberID' => $member->memberID,
        'amount' => 30,
        'status' => $status,
        'paid_at' => $status === 'paid' ? '2026-04-01' : null,
    ]);

    if ($prescribedAt) {
        MembershipFeePrescription::create([
            'entryID' => $entry->entryID,
            'memberID' => $member->memberID,
            'yearID' => test()->year->yearID,
            'type' => 'prescription',
            'file_path' => 'x.pdf',
            'file_name' => 'x.pdf',
            'sent_at' => $prescribedAt,
        ]);
    }

    return $entry;
}

describe('page layout', function () {
    it('shows the fee list by default and settings in their own tab', function () {
        overviewFee('Huber', 'huber@example.com');

        Livewire::test(MembershipFeesIndex::class)
            ->assertSet('tab', 'beitraege')
            ->assertSee('Huber')
            ->assertDontSee('Erinnerungsregeln speichern')
            ->call('setTab', 'einstellungen')
            ->assertSee('Standardbetrag 2026')
            ->assertSee('Erinnerungsregeln speichern')
            ->assertDontSee('Huber');
    });

    it('loads the reminder rules of the selected year', function () {
        $other = MembershipFeeYear::create([
            'year' => 2025, 'name' => 'Beitrag 2025', 'default_amount' => 25, 'active' => false,
            'first_reminder_after_days' => 7, 'reminder_interval_days' => 10, 'max_reminders' => 4,
        ]);

        Livewire::test(MembershipFeesIndex::class)
            ->assertSet('firstReminderAfterDays', 14)
            ->assertSet('reminderIntervalDays', 21)
            ->assertSet('maxReminders', 2)
            ->set('yearId', $other->yearID)
            ->assertSet('firstReminderAfterDays', 7)
            ->assertSet('reminderIntervalDays', 10)
            ->assertSet('maxReminders', 4);
    });

    it('sums up the year in the status bar', function () {
        overviewFee('Huber', 'huber@example.com', prescribedAt: '2026-03-01');
        overviewFee('Gruber', 'gruber@example.com');
        overviewFee('Bauer', status: 'paid');
        overviewFee('Moser', status: 'exempt');

        $status = app(MembershipFeeYearStatus::class);
        $steps = collect($status->status($this->year, $status->entries($this->year)))->keyBy('key');

        expect($steps['year']['detail'])->toBe('30,00 € · fällig 31.03.')
            ->and($steps['prescriptions']['detail'])->toBe('2 von 3 versendet')
            ->and($steps['prescriptions']['done'])->toBeFalse()
            ->and($steps['reminders']['detail'])->toBe('1 fällig')
            ->and($steps['payments']['detail'])->toBe('1 von 3 bezahlt · 60,00 € offen')
            ->and($steps['close']['done'])->toBeFalse();
    });
});

describe('filters and export', function () {
    it('combines the dispatch and email filters and keeps the dashboard links working', function () {
        overviewFee('Huber', 'huber@example.com', prescribedAt: '2026-03-01');
        overviewFee('Gruber', 'gruber@example.com');
        overviewFee('Postler');

        Livewire::test(MembershipFeesIndex::class)
            ->set('reminderFilter', 'none')
            ->assertSee('Gruber')
            ->assertSee('Postler')
            ->assertDontSee('Huber')
            ->set('emailFilter', 'without_email')
            ->assertSee('Postler')
            ->assertDontSee('Gruber');

        Livewire::withQueryParams(['statusFilter' => 'open', 'emailFilter' => 'without_email'])
            ->test(MembershipFeesIndex::class)
            ->assertSee('Postler')
            ->assertDontSee('Gruber');
    });

    it('finds a fee by the payment reference printed on the letter', function (string $format) {
        $huber = overviewFee('Huber');
        overviewFee('Gruber');

        Livewire::test(MembershipFeesIndex::class)
            ->assertSee(sprintf('MB2026-%05d', $huber->entryID))
            ->set('search', sprintf($format, $huber->entryID))
            ->assertSee('Huber')
            ->assertDontSee('Gruber');
    })->with([
        'as printed' => 'MB2026-%05d',
        'changed by the bank' => 'Beitrag mb 2026 %05d',
        'without leading zeros' => 'MB2026-%d',
        'number only' => '%05d',
    ]);

    it('does not treat letters of a name as a reference', function () {
        overviewFee('Lamberger');
        overviewFee('Gruber');

        Livewire::test(MembershipFeesIndex::class)
            ->set('search', 'mb')
            ->assertSee('Lamberger')
            ->assertDontSee('Gruber');
    });

    it('names the year when the reference belongs to another one', function () {
        $huber = overviewFee('Huber');
        $nextYear = MembershipFeeYear::create(['year' => 2027, 'name' => 'Mitgliedsbeitrag 2027', 'default_amount' => 30, 'active' => true]);

        Livewire::test(MembershipFeesIndex::class)
            ->set('yearId', $nextYear->yearID)
            ->set('search', sprintf('MB2026-%05d', $huber->entryID))
            ->assertDontSee('Huber')
            ->assertSee('gehört zum Beitragsjahr 2026');
    });

    it('exports the filtered list to Excel', function () {
        Excel::fake();
        overviewFee('Huber', 'huber@example.com');
        overviewFee('Bauer', status: 'paid');

        Livewire::test(MembershipFeesIndex::class)
            ->set('statusFilter', 'paid')
            ->call('exportExcel');

        Excel::assertDownloaded('mitgliedsbeitraege-2026-2026-06-15.xlsx', function (MembershipFeesExport $export) {
            $rows = $export->array();

            return count($rows) === 1 && $rows[0][0] === 'Bauer' && $rows[0][4] === 'Bezahlt' && $rows[0][5] === '01.04.2026';
        });
    });
});

describe('marking as paid', function () {
    it('marks one fee as paid with today', function () {
        $entry = overviewFee('Huber', 'huber@example.com');

        Livewire::test(MembershipFeesIndex::class)->call('markPaid', $entry->entryID);

        expect($entry->fresh())
            ->status->toBe('paid')
            ->paid_at->toDateString()->toBe('2026-06-15');
    });

    it('can undo the last quick payment', function () {
        $entry = overviewFee('Huber', 'huber@example.com');

        Livewire::test(MembershipFeesIndex::class)
            ->call('markPaid', $entry->entryID)
            ->assertSet('lastPaidEntryId', $entry->entryID)
            ->assertSee('Max Huber als bezahlt markiert')
            ->call('undoMarkPaid')
            ->assertSet('lastPaidEntryId', null);

        expect($entry->fresh())
            ->status->toBe('open')
            ->paid_at->toBeNull();
    });

    it('marks the selected open fees as paid in one log entry', function () {
        $huber = overviewFee('Huber', 'huber@example.com');
        $gruber = overviewFee('Gruber');
        $exempt = overviewFee('Moser', status: 'exempt');

        Livewire::test(MembershipFeesIndex::class)
            ->set('selectedEntries', [(string) $huber->entryID, (string) $gruber->entryID, (string) $exempt->entryID])
            ->call('markSelectedPaid')
            ->assertSet('selectedEntries', []);

        expect($huber->fresh()->status)->toBe('paid')
            ->and($gruber->fresh()->paid_at->toDateString())->toBe('2026-06-15')
            ->and($exempt->fresh()->status)->toBe('exempt')
            ->and(ActivityLog::query()->where('action', 'fee.entries_marked_paid')->sole()->description)
            ->toBe('2 Beiträge 2026 wurden als bezahlt markiert.');
    });

    it('does not change a closed year', function () {
        $entry = overviewFee('Huber', 'huber@example.com');
        $this->year->update(['active' => false]);

        Livewire::test(MembershipFeesIndex::class)
            ->call('markPaid', $entry->entryID)
            ->set('selectedEntries', [(string) $entry->entryID])
            ->call('markSelectedPaid');

        expect($entry->fresh()->status)->toBe('open');
    });
});

describe('guided dispatch', function () {
    it('sends prescriptions only to open fees without one that have an email address', function () {
        Mail::fake();
        overviewFee('Huber', 'huber@example.com');
        overviewFee('Schon', 'schon@example.com', prescribedAt: '2026-03-01');
        overviewFee('Bezahlt', 'bezahlt@example.com', status: 'paid');
        overviewFee('Postler');

        Livewire::test(MembershipFeesIndex::class)
            ->call('setTab', 'versand')
            ->assertSee('Per E-Mail senden (1)')
            ->assertSee('PDF für Post (1)')
            ->call('sendPendingPrescriptions')
            ->assertSet('showResendDialog', false)
            ->assertSet('selectedEntries', []);

        Mail::assertSent(MembershipFeePrescriptionMail::class, 1);
        Mail::assertSent(MembershipFeePrescriptionMail::class, fn ($mail) => $mail->hasTo('huber@example.com'));
    });

    it('records prescriptions printed for post so reminders can follow', function () {
        $postler = overviewFee('Postler');
        overviewFee('Huber', 'huber@example.com');

        Livewire::test(MembershipFeesIndex::class)
            ->call('printPendingPrescriptions')
            ->assertRedirect(route('membership-fees.prescriptions.selected', ['entries' => $postler->entryID, 'post' => 1]));

        $this->get(route('membership-fees.prescriptions.selected', ['entries' => $postler->entryID, 'post' => 1]))->assertOk();

        $letter = MembershipFeePrescription::query()->sole();

        expect($letter->entryID)->toBe($postler->entryID)
            ->and($letter->type)->toBe('prescription')
            ->and($letter->delivery_method)->toBe('post')
            ->and(ActivityLog::query()->where('action', 'fee.prescriptions_printed')->exists())->toBeTrue();

        $this->get(route('membership-fees.prescriptions.selected', ['entries' => $postler->entryID]))->assertOk();
        expect(MembershipFeePrescription::query()->count())->toBe(1);
    });

    it('sends selected letters by post even when the member has an email address', function () {
        $rejected = overviewFee('Abgelehnt', 'abgelehnt@example.test');
        $paid = overviewFee('Bezahlt', 'bezahlt@example.test', 'paid');

        $page = Livewire::test(MembershipFeesIndex::class)
            ->set('selectedEntries', [(string) $rejected->entryID, (string) $paid->entryID])
            ->call('printSelectedForPost')
            ->assertSet('selectedEntries', []);

        $this->get($page->effects['redirect'])->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $letter = MembershipFeePrescription::query()->sole();

        expect($letter->entryID)->toBe($rejected->entryID)
            ->and($letter->delivery_method)->toBe('post')
            ->and($letter->sent_at)->not->toBeNull();

        $status = app(MembershipFeeYearStatus::class);
        expect($status->pendingPrescriptions($status->entries($this->year))['email'])->toBeEmpty();
    });

    it('sends only due reminders by email', function () {
        Mail::fake();
        overviewFee('Faellig', 'faellig@example.com', prescribedAt: '2026-03-01');
        overviewFee('Neu', 'neu@example.com');
        overviewFee('Postler', prescribedAt: '2026-03-01');

        Livewire::test(MembershipFeesIndex::class)->call('sendDueReminders');

        Mail::assertSent(MembershipFeePrescriptionMail::class, 1);
        Mail::assertSent(MembershipFeePrescriptionMail::class, fn ($mail) => $mail->hasTo('faellig@example.com'));

        expect(MembershipFeePrescription::query()->where('type', 'reminder')->count())->toBe(1);
    });
});

describe('dispatch problems', function () {
    it('skips a rejected address, names the member and sends the rest', function () {
        rejectingMailServer('abgelehnt@example.com');
        $first = overviewFee('Erster', 'erster@example.com');
        $rejected = overviewFee('Abgelehnt', 'abgelehnt@example.com');
        $last = overviewFee('Letzter', 'letzter@example.com');

        Livewire::test(MembershipFeesIndex::class)->call('sendPendingPrescriptions')
            ->assertSee('2 Beitragsvorschreibung(en)')
            ->assertSee('Max Abgelehnt (E-Mail-Adresse abgelehnt)');

        expect(MembershipFeePrescription::query()->pluck('entryID')->all())->toBe([$first->entryID, $last->entryID])
            ->and(ActivityLog::query()->where('action', 'fee.prescriptions_sent')->sole()->description)->toContain('2 Mitglieder')
            ->and(Storage::disk('local')->allFiles('membership-fees/2026/'.$rejected->memberID))->toBe([]);
    });

    it('skips a rejected address when sending reminders', function () {
        rejectingMailServer('abgelehnt@example.com');
        overviewFee('Abgelehnt', 'abgelehnt@example.com', prescribedAt: '2026-03-01');
        $last = overviewFee('Letzter', 'letzter@example.com', prescribedAt: '2026-03-01');

        Livewire::test(MembershipFeesIndex::class)->call('sendDueReminders')->assertSee('Max Abgelehnt (E-Mail-Adresse abgelehnt)');

        expect(MembershipFeePrescription::query()->where('type', 'reminder')->sole()->entryID)->toBe($last->entryID);
    });

    it('reports a rejected address for a single prescription', function () {
        rejectingMailServer('abgelehnt@example.com');
        $entry = overviewFee('Abgelehnt', 'abgelehnt@example.com');

        Livewire::test(MembershipFeesIndex::class)->call('requestEmailSend', $entry->entryID)
            ->assertSee('Max Abgelehnt (E-Mail-Adresse abgelehnt)');

        expect(MembershipFeePrescription::query()->exists())->toBeFalse()
            ->and(ActivityLog::query()->where('action', 'fee.prescriptions_sent')->exists())->toBeFalse();
    });

    it('sends large dispatches in steps, shows the progress and logs them once', function () {
        rejectingMailServer('zwei@example.com', secondsPerMail: 5);
        $ids = collect(['Eins', 'Zwei', 'Drei'])->map(fn (string $name) => overviewFee($name, strtolower($name).'@example.com')->entryID);

        Livewire::test(MembershipFeesIndex::class)
            ->call('sendPendingPrescriptions')
            ->assertSee('1 von 3 E-Mails erledigt')
            ->call('continueBulkSend')
            ->assertSee('2 von 3 E-Mails erledigt')
            ->assertSee('1 nicht versendet')
            ->call('continueBulkSend')
            ->assertSet('bulkSend', null)
            ->assertSee('2 Beitragsvorschreibung(en)')
            ->assertSee('Max Zwei (E-Mail-Adresse abgelehnt)');

        expect(MembershipFeePrescription::query()->pluck('entryID')->all())->toBe([$ids[0], $ids[2]])
            ->and(ActivityLog::query()->where('action', 'fee.prescriptions_sent')->sole()->description)->toContain('2 Mitglieder');
    });

    it('can be stopped and keeps the unsent members selected', function () {
        rejectingMailServer(secondsPerMail: 5);
        $ids = collect(['Eins', 'Zwei'])->map(fn (string $name) => (string) overviewFee($name, strtolower($name).'@example.com')->entryID);

        Livewire::test(MembershipFeesIndex::class)
            ->set('selectedEntries', $ids->all())
            ->call('sendSelectedByEmail')
            ->call('stopBulkSend')
            ->assertSet('bulkSend', null)
            ->assertSet('selectedEntries', [$ids[1]])
            ->assertSee('noch 1 offen');

        expect(MembershipFeePrescription::query()->count())->toBe(1);
    });

    it('does not send twice when a second window already sent the rest', function (string $action, ?string $prescribedAt, string $type) {
        rejectingMailServer(secondsPerMail: 5);
        overviewFee('Eins', 'eins@example.com', prescribedAt: $prescribedAt);
        overviewFee('Zwei', 'zwei@example.com', prescribedAt: $prescribedAt);

        $first = Livewire::test(MembershipFeesIndex::class)->call($action);
        Livewire::test(MembershipFeesIndex::class)->call($action)->assertSet('bulkSend', null);
        $first->call('continueBulkSend')->assertSet('bulkSend', null);

        expect(MembershipFeePrescription::query()->where('type', $type)->count())->toBe(2);
    })->with([
        'prescriptions' => ['sendPendingPrescriptions', null, 'prescription'],
        'reminders' => ['sendDueReminders', '2026-03-01', 'reminder'],
    ]);

    it('records a sent prescription before filing the copy with its PDF', function () {
        $recorded = null;
        $copy = '';
        $this->mock(ImapSentMailService::class)->shouldReceive('append')->once()
            ->andReturnUsing(function (string $rawMessage) use (&$recorded, &$copy) {
                $copy = $rawMessage;
                $recorded = MembershipFeePrescription::query()->count();
            });
        overviewFee('Huber', 'huber@example.com');

        Livewire::test(MembershipFeesIndex::class)->call('sendPendingPrescriptions');

        expect($recorded)->toBe(1)
            ->and($copy)->toContain('application/pdf')->toContain('filename=Mitgliedsbeitrag_2026_Huber_');
    });

    it('files copies of other mails with their attachments', function () {
        $copy = '';
        $service = Mockery::mock(ImapSentMailService::class)->makePartial();
        $service->shouldReceive('append')->once()->andReturnUsing(function (string $rawMessage) use (&$copy) {
            $copy = $rawMessage;
        });

        $service->sendAndAppend(new BirthdayListMail('Juni 2026', 1, '%PDF-', 'Liste.pdf'), 'huber@example.com');

        expect($copy)->toContain('filename=Liste.pdf');
    });
});
