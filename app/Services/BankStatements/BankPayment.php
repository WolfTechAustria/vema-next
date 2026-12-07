<?php

namespace App\Services\BankStatements;

use Carbon\CarbonImmutable;

/**
 * Eine eingegangene Zahlung aus einem Kontoauszug (CAMT oder CSV).
 */
final readonly class BankPayment
{
    public function __construct(
        public CarbonImmutable $bookingDate,
        public float $amount,
        public ?string $debtorName,
        public ?string $debtorIban,
        public string $remittance,
        public ?string $bankReference = null,
    ) {}

    /**
     * Eindeutiger Fingerabdruck – erkennt dieselbe Zahlung bei erneutem Import.
     */
    public function hash(): string
    {
        if ($this->bankReference !== null && $this->bankReference !== '' && strtoupper($this->bankReference) !== 'NOTPROVIDED') {
            return hash('sha256', 'ref|'.$this->bankReference.'|'.number_format($this->amount, 2, '.', ''));
        }

        return hash('sha256', implode('|', [
            $this->bookingDate->toDateString(),
            number_format($this->amount, 2, '.', ''),
            mb_strtolower(trim((string) $this->debtorName)),
            strtoupper(preg_replace('/\s+/', '', (string) $this->debtorIban)),
            mb_strtolower(preg_replace('/\s+/', ' ', trim($this->remittance))),
        ]));
    }

    /**
     * @return array{bookingDate: string, amount: float, debtorName: ?string, debtorIban: ?string, remittance: string, bankReference: ?string}
     */
    public function toArray(): array
    {
        return [
            'bookingDate' => $this->bookingDate->toDateString(),
            'amount' => $this->amount,
            'debtorName' => $this->debtorName,
            'debtorIban' => $this->debtorIban,
            'remittance' => $this->remittance,
            'bankReference' => $this->bankReference,
        ];
    }

    /**
     * @param  array{bookingDate: string, amount: float|int|string, debtorName: ?string, debtorIban: ?string, remittance: string, bankReference: ?string}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            CarbonImmutable::parse($data['bookingDate']),
            (float) $data['amount'],
            $data['debtorName'],
            $data['debtorIban'],
            $data['remittance'],
            $data['bankReference'] ?? null,
        );
    }
}
