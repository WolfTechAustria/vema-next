<?php

use App\Enums\CashBookEntryType;
use App\Enums\Feature;
use App\Enums\Plan;
use App\Livewire\MembershipFees\BankImport;
use App\Livewire\MembershipFees\Index as MembershipFeesIndex;
use App\Models\ActivityLog;
use App\Models\BankTransaction;
use App\Models\CashBookEntry;
use App\Models\CashBookYear;
use App\Models\Member;
use App\Models\MembershipFeeEntry;
use App\Models\MembershipFeeYear;
use App\Models\SepaMandate;
use App\Models\Setting;
use App\Models\User;
use App\Services\BankStatements\BankPayment;
use App\Services\BankStatements\PaymentMatcher;
use App\Services\MembershipFeePaymentReference;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->actingAs(bankImportUser('kassier'));

    $this->year = MembershipFeeYear::create(['year' => 2026, 'name' => 'Beitrag 2026', 'default_amount' => 30, 'active' => true]);
    $this->max = Member::create(['gender' => 'm', 'name' => 'Max', 'surname' => 'Muster', 'active' => 1]);
    $this->anna = Member::create(['gender' => 'w', 'name' => 'Anna', 'surname' => 'Huber', 'active' => 1]);
    $this->maxEntry = MembershipFeeEntry::create(['yearID' => $this->year->yearID, 'memberID' => $this->max->memberID, 'amount' => 30, 'status' => 'open']);
    $this->annaEntry = MembershipFeeEntry::create(['yearID' => $this->year->yearID, 'memberID' => $this->anna->memberID, 'amount' => 25, 'status' => 'open']);

    $this->cashYear = CashBookYear::factory()->create(['start_date' => '2026-01-01', 'end_date' => '2026-12-31']);
    $this->ref = fn (MembershipFeeEntry $entry) => app(MembershipFeePaymentReference::class)->for($entry);
});

function bankImportUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate($role, 'web'));

    return $user;
}

function bankPayment(float $amount, string $text, ?string $name = null, ?string $iban = null, string $date = '2026-03-02'): BankPayment
{
    return new BankPayment(CarbonImmutable::parse($date), $amount, $name, $iban, $text);
}

function camtStatement(array $payments): UploadedFile
{
    $entries = collect($payments)->map(fn (array $payment, int $index) => '<Ntry><Amt Ccy="EUR">'.$payment['amount'].'</Amt><CdtDbtInd>CRDT</CdtDbtInd>'
        .'<BookgDt><Dt>2026-03-02</Dt></BookgDt><AcctSvcrRef>T'.$index.'-'.$payment['text'].'</AcctSvcrRef><NtryDtls><TxDtls>'
        .'<RltdPties><Dbtr><Nm>'.$payment['name'].'</Nm></Dbtr></RltdPties><RmtInf><Ustrd>'.$payment['text'].'</Ustrd></RmtInf>'
        .'</TxDtls></NtryDtls></Ntry>')->implode('');

    return UploadedFile::fake()->createWithContent('auszug.xml', '<?xml version="1.0"?><Document xmlns="urn:iso:std:iso:20022:tech:xsd:camt.053.001.02"><BkToCstmrStmt><Stmt>'.$entries.'</Stmt></BkToCstmrStmt></Document>');
}

describe('matching', function () {
    it('is sure when reference and amount match', function () {
        expect(app(PaymentMatcher::class)->match(bankPayment(30, 'Beitrag '.($this->ref)($this->maxEntry))))
            ->toMatchArray(['confidence' => PaymentMatcher::SURE, 'entryID' => $this->maxEntry->entryID]);
    });

    it('only suggests when the amount differs from the reference', function () {
        expect(app(PaymentMatcher::class)->match(bankPayment(20, ($this->ref)($this->maxEntry))))
            ->toMatchArray(['confidence' => PaymentMatcher::SUGGESTION, 'entryID' => $this->maxEntry->entryID]);
    });

    it('suggests by member name or known IBAN with the same amount', function () {
        $mandate = SepaMandate::factory()->create(['memberID' => $this->anna->memberID]);

        expect(app(PaymentMatcher::class)->match(bankPayment(30, 'Mitgliedsbeitrag', 'MUSTER MAX')))
            ->toMatchArray(['confidence' => PaymentMatcher::SUGGESTION, 'entryID' => $this->maxEntry->entryID])
            ->and(app(PaymentMatcher::class)->match(bankPayment(25, 'Beitrag', 'Familie H.', $mandate->iban)))
            ->toMatchArray(['confidence' => PaymentMatcher::SUGGESTION, 'entryID' => $this->annaEntry->entryID]);
    });

    it('never offers paid, collected or closed-year fees', function () {
        $this->maxEntry->update(['status' => 'paid']);
        $this->annaEntry->update(['status' => 'pending']);

        expect(app(PaymentMatcher::class)->match(bankPayment(30, ($this->ref)($this->maxEntry)))['entryID'])->toBeNull()
            ->and(app(PaymentMatcher::class)->match(bankPayment(25, 'Anna Huber'))['entryID'])->toBeNull();
    });

    it('does not hand out the same fee twice in one statement', function () {
        $results = app(PaymentMatcher::class)->matchAll([
            bankPayment(30, ($this->ref)($this->maxEntry)),
            bankPayment(30, ($this->ref)($this->maxEntry)),
        ]);

        expect($results[0]['entryID'])->toBe($this->maxEntry->entryID)
            ->and($results[1]['entryID'])->toBeNull();
    });
});

describe('import', function () {
    it('books checked payments as paid transfers with one cash book income each', function () {
        Livewire::test(BankImport::class)
            ->set('statement', camtStatement([
                ['amount' => '30.00', 'name' => 'Max Muster', 'text' => ($this->ref)($this->maxEntry)],
                ['amount' => '25.00', 'name' => 'Anna Huber', 'text' => 'Beitrag'],
                ['amount' => '100.00', 'name' => 'Spender GmbH', 'text' => 'Spende'],
            ]))
            ->assertSet('step', 'review')
            ->assertSet('rows.0.take', true)
            ->assertSet('rows.1.take', false)
            ->assertSee('Vorschlag')
            ->call('toggleTake', 1)
            ->call('apply')
            ->assertSet('step', 'upload')
            ->assertSee('Spender GmbH');

        expect($this->maxEntry->fresh())
            ->status->toBe('paid')
            ->payment_method->toBe('transfer')
            ->and($this->maxEntry->fresh()->paid_at->toDateString())->toBe('2026-03-02')
            ->and($this->annaEntry->fresh()->status)->toBe('paid');

        $incomes = CashBookEntry::query()->orderBy('receipt_number')->get();

        expect($incomes)->toHaveCount(2)
            ->and($incomes->first())
            ->type->toBe(CashBookEntryType::Income)
            ->category->toBe('Mitgliedsbeiträge')
            ->description->toBe('Mitgliedsbeitrag 2026 – Max Muster')
            ->and((float) $incomes->first()->amount)->toBe(30.0)
            ->and($this->maxEntry->fresh()->cashBookEntryID)->toBe($incomes->first()->cashBookEntryID);

        expect(BankTransaction::query()->pluck('status')->sort()->values()->all())->toBe(['matched', 'matched', 'open'])
            ->and(ActivityLog::query()->where('action', 'fee.bank_import')->sole()->description)->toContain('2 Zahlung(en) über 55,00 €');
    });

    it('recognises an already imported statement', function () {
        $statement = [['amount' => '30.00', 'name' => 'Max Muster', 'text' => ($this->ref)($this->maxEntry)]];

        Livewire::test(BankImport::class)->set('statement', camtStatement($statement))->call('apply');

        Livewire::test(BankImport::class)
            ->set('statement', camtStatement($statement))
            ->assertSet('rows.0.known', 'matched')
            ->assertSet('rows.0.take', false)
            ->assertSee('schon verbucht')
            ->call('apply');

        expect(CashBookEntry::query()->count())->toBe(1);
    });

    it('marks fees as paid without booking when no cash book year is open', function () {
        $this->cashYear->update(['closed_at' => now()]);

        Livewire::test(BankImport::class)
            ->set('statement', camtStatement([['amount' => '30.00', 'name' => 'Max Muster', 'text' => ($this->ref)($this->maxEntry)]]))
            ->assertSee('nur abgehakt')
            ->call('apply');

        expect($this->maxEntry->fresh()->status)->toBe('paid')
            ->and(CashBookEntry::query()->count())->toBe(0);
    });

    it('reads CSV exports with a column mapping that is remembered', function () {
        $csv = "Buchungsdatum;Auftraggeber;Betrag;Verwendungszweck\n02.03.2026;Max Muster;30,00;".($this->ref)($this->maxEntry)."\n";

        Livewire::test(BankImport::class)
            ->set('statement', UploadedFile::fake()->createWithContent('umsaetze.csv', $csv))
            ->assertSet('step', 'mapping')
            ->assertSet('mapping.amount', 2)
            ->call('applyMapping')
            ->assertSet('step', 'review')
            ->assertSet('rows.0.confidence', PaymentMatcher::SURE);

        expect(Setting::current()->bank_csv_mapping['mapping']['text'])->toBe(3);
    });

    it('assigns or hides payments left open from an earlier statement', function () {
        Livewire::test(BankImport::class)
            ->set('statement', camtStatement([
                ['amount' => '25.00', 'name' => 'Familie H.', 'text' => 'Beitrag'],
                ['amount' => '100.00', 'name' => 'Spender GmbH', 'text' => 'Spende'],
            ]))
            ->call('apply');

        $familyPayment = BankTransaction::query()->where('debtor_name', 'Familie H.')->sole();
        $donation = BankTransaction::query()->where('debtor_name', 'Spender GmbH')->sole();

        Livewire::test(BankImport::class)
            ->call('startAssign', null, $familyPayment->transactionID)
            ->set('entrySearch', 'huber')
            ->assertSee('Huber Anna')
            ->set('entrySearch', app(MembershipFeePaymentReference::class)->for($this->annaEntry))
            ->assertSee('Huber Anna')
            ->call('chooseEntry', $this->annaEntry->entryID)
            ->call('ignoreTransaction', $donation->transactionID);

        expect($this->annaEntry->fresh()->status)->toBe('paid')
            ->and($familyPayment->fresh()->status)->toBe('matched')
            ->and($donation->fresh()->status)->toBe('ignored');
    });

    it('is only available to admins and kassiers', function () {
        $this->actingAs(bankImportUser('zeugwart'));

        Livewire::test(BankImport::class)->assertForbidden();
    });

    it('belongs to the Verein plan like SEPA direct debit', function () {
        expect(Plan::Basis->defaultFeatures())->not->toContain(Feature::BankImport)
            ->and(Plan::Verein->defaultFeatures())->toContain(Feature::BankImport);
    });
});

describe('manual payments', function () {
    // Gebucht wird mit dem heutigen Datum, das Vereinsjahr oben ist 2026.
    beforeEach(fn () => $this->travelTo('2026-06-15 10:00:00'));

    it('does not touch the cash book unless the setting is on', function () {
        Livewire::test(MembershipFeesIndex::class)->call('markPaid', $this->maxEntry->entryID);

        expect($this->maxEntry->fresh()->status)->toBe('paid')
            ->and(CashBookEntry::query()->count())->toBe(0);
    });

    it('books manual payments when enabled and removes the booking again on undo', function () {
        Livewire::test(MembershipFeesIndex::class)
            ->set('tab', 'einstellungen')
            ->set('manualPaymentsToCashBook', true)
            ->call('markPaid', $this->maxEntry->entryID)
            ->call('markPaid', $this->maxEntry->entryID);

        expect(Setting::current()->fee_manual_payments_to_cash_book)->toBeTrue()
            ->and(CashBookEntry::query()->count())->toBe(1);

        Livewire::test(MembershipFeesIndex::class)
            ->set('selectedEntries', [(string) $this->annaEntry->entryID])
            ->call('markSelectedPaid');

        expect(CashBookEntry::query()->count())->toBe(2);

        Livewire::test(MembershipFeesIndex::class)
            ->set('lastPaidEntryId', $this->maxEntry->entryID)
            ->call('undoMarkPaid');

        expect($this->maxEntry->fresh())->status->toBe('open')->cashBookEntryID->toBeNull()
            ->and(CashBookEntry::query()->count())->toBe(1);
    });

    it('keeps bookings of a closed cash book year and says so', function () {
        Setting::current()->update(['fee_manual_payments_to_cash_book' => true]);

        Livewire::test(MembershipFeesIndex::class)->call('markPaid', $this->maxEntry->entryID);
        $this->cashYear->update(['closed_at' => now()]);

        Livewire::test(MembershipFeesIndex::class)
            ->call('updateStatus', $this->maxEntry->entryID, 'open')
            ->assertSee('abgeschlossenen Vereinsjahr');

        expect(CashBookEntry::query()->count())->toBe(1)
            ->and($this->maxEntry->fresh()->status)->toBe('open');
    });
});
