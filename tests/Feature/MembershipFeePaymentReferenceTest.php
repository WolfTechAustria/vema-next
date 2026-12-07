<?php

use App\Models\Member;
use App\Models\MembershipFeeEntry;
use App\Models\MembershipFeeYear;
use App\Models\SepaMandate;
use App\Models\Setting;
use App\Services\EpcQrCode;
use App\Services\MembershipFeePaymentReference;

beforeEach(function () {
    $this->year = MembershipFeeYear::create(['year' => 2026, 'name' => 'Beitrag 2026', 'default_amount' => 30, 'active' => true]);
    $this->member = Member::create(['gender' => 'm', 'name' => 'Max', 'surname' => 'Muster', 'active' => 1]);
    $this->entry = MembershipFeeEntry::create(['yearID' => $this->year->yearID, 'memberID' => $this->member->memberID, 'amount' => 30, 'status' => 'open']);
    $this->reference = app(MembershipFeePaymentReference::class);
});

it('builds a payment reference from year and entry', function () {
    expect($this->reference->for($this->entry))->toBe(sprintf('MB2026-%05d', $this->entry->entryID));
});

it('finds the reference even when the bank splits or reformats it', function (string $text) {
    expect($this->reference->parse(sprintf($text, $this->entry->entryID)))->toBe($this->entry->entryID);
})->with([
    'original' => ['Beitrag MB2026-%05d'],
    'with spaces' => ['MB 2026 %05d Max Muster'],
    'lower case without zeros' => ['mb2026-%d'],
]);

it('ignores references with the wrong year or unknown entries', function () {
    expect($this->reference->parse(sprintf('MB2025-%05d', $this->entry->entryID)))->toBeNull()
        ->and($this->reference->parse('MB2026-99999'))->toBeNull()
        ->and($this->reference->parse('Spende Zeltfest'))->toBeNull();
});

it('creates an EPC QR code only when the club has an IBAN', function () {
    $settings = Setting::current();
    $settings->update(['name' => 'SG Angerberg', 'iban' => 'AT61 1904 3002 3457 3201', 'bic' => 'BKAUATWW']);

    expect(app(EpcQrCode::class)->payload(30, 'MB2026-00001', $settings))
        ->toBe("BCD\n002\n1\nSCT\nBKAUATWW\nSG Angerberg\nAT611904300234573201\nEUR30.00\n\n\nMB2026-00001")
        ->and(app(EpcQrCode::class)->dataUri(30, 'MB2026-00001', $settings))->toStartWith('data:image/svg+xml;base64,');

    $settings->update(['iban' => null]);

    expect(app(EpcQrCode::class)->dataUri(30, 'MB2026-00001', $settings->fresh()))->toBeNull();
});

it('prints bank details, reference and QR code on fee letters', function () {
    Setting::current()->update(['name' => 'SG Angerberg', 'iban' => 'AT611904300234573201']);

    $html = view('pdf.partials.fee-payment', ['entry' => $this->entry->fresh(['member', 'year']), 'amount' => 30])->render();

    expect($html)->toContain('AT61 1904 3002 3457 3201')
        ->toContain('Verwendungszweck: '.$this->reference->for($this->entry))
        ->toContain('30,00 €')
        ->toContain('data:image/svg+xml;base64,');
});

it('tells members with a SEPA mandate not to transfer', function () {
    Setting::current()->update(['iban' => 'AT611904300234573201']);
    SepaMandate::factory()->create(['memberID' => $this->member->memberID]);

    $html = view('pdf.partials.fee-payment', ['entry' => $this->entry->fresh(['member', 'year']), 'amount' => 30])->render();

    expect($html)->toContain('SEPA-Lastschrift')
        ->not->toContain('Verwendungszweck');
});

it('asks for no payment when the fee is waived', function () {
    Setting::current()->update(['iban' => 'AT611904300234573201']);
    $this->entry->update(['amount' => 0]);

    $html = view('pdf.partials.fee-payment', ['entry' => $this->entry->fresh(['member', 'year']), 'amount' => 0])->render();

    expect($html)->not->toContain('Verwendungszweck')
        ->not->toContain('SEPA-Lastschrift');
});
