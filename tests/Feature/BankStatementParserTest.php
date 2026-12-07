<?php

use App\Services\BankStatements\BankPayment;
use App\Services\BankStatements\CamtParser;
use App\Services\BankStatements\CsvParser;

it('reads credits from a CAMT.053 statement and splits batch bookings', function () {
    $payments = app(CamtParser::class)->parse(file_get_contents(base_path('tests/Fixtures/bank/camt053.xml')));

    expect($payments)->toHaveCount(3)
        ->and(array_map(fn (BankPayment $payment) => $payment->amount, $payments))->toBe([30.0, 25.0, 30.0]);

    expect($payments[0])
        ->debtorName->toBe('Max Muster')
        ->debtorIban->toBe('AT021100000012345678')
        ->remittance->toBe('Mitgliedsbeitrag MB 2026 00001')
        ->and($payments[0]->bookingDate->toDateString())->toBe('2026-03-02');

    expect($payments[1]->debtorName)->toBe('Anna Huber')
        ->and($payments[1]->hash())->not->toBe($payments[2]->hash());
});

it('rejects files that are not a CAMT statement', function () {
    app(CamtParser::class)->parse('<html><body>Kein Auszug</body></html>');
})->throws(InvalidArgumentException::class);

it('reads a George style CSV export in Windows-1252 with decimal commas', function () {
    $parser = app(CsvParser::class);
    $csv = $parser->read(file_get_contents(base_path('tests/Fixtures/bank/george.csv')));

    expect($csv['hasHeader'])->toBeTrue()
        ->and($csv['headers'][4])->toBe('Währung');

    $mapping = $parser->guessMapping($csv['headers'], $csv['rows']);

    expect($mapping)->toBe(['date' => 0, 'amount' => 3, 'name' => 1, 'iban' => 2, 'text' => 5, 'reference' => 6]);

    $payments = $parser->payments($csv['rows'], $mapping);

    expect($payments)->toHaveCount(2)
        ->and($payments[0]->debtorName)->toBe('Jürgen Müller')
        ->and($payments[0]->remittance)->toBe('Mitgliedsbeitrag MB2026-00001')
        ->and($payments[1]->amount)->toBe(1025.0)
        ->and($payments[1]->bookingDate->toDateString())->toBe('2026-03-05');
});

it('guesses date, amount and text columns of exports without a header line', function () {
    $parser = app(CsvParser::class);
    $csv = $parser->read("02.03.2026;Gutschrift Max Muster MB2026-00001;02.03.2026;+30,00;EUR\n");

    expect($csv['hasHeader'])->toBeFalse();

    $payments = $parser->payments($csv['rows'], $parser->guessMapping($csv['headers'], $csv['rows']));

    expect($payments)->toHaveCount(1)
        ->and($payments[0]->amount)->toBe(30.0)
        ->and($payments[0]->remittance)->toContain('MB2026-00001');
});
