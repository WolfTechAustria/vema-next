<?php

namespace App\Services\BankStatements;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use SimpleXMLElement;

/**
 * Liest Gutschriften aus einem CAMT.053-Kontoauszug (Versionen .02 bis .08).
 * Namespaces werden entfernt, damit alle Versionen gleich behandelt werden.
 */
class CamtParser
{
    /**
     * @return list<BankPayment>
     */
    public function parse(string $xml): array
    {
        $xml = preg_replace('/\sxmlns(:\w+)?="[^"]*"/', '', $xml) ?? $xml;
        $xml = preg_replace('/<(\/?)\w+:/', '<$1', $xml) ?? $xml;

        $previous = libxml_use_internal_errors(true);
        $document = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET);
        libxml_use_internal_errors($previous);

        if ($document === false || $document->xpath('//Stmt') === []) {
            throw new InvalidArgumentException('Die Datei ist kein gültiger CAMT.053-Kontoauszug.');
        }

        $payments = [];

        foreach ($document->xpath('//Stmt/Ntry') as $entry) {
            if ($this->text($entry, 'CdtDbtInd') !== 'CRDT' || $this->text($entry, 'RvslInd') === 'true') {
                continue;
            }

            $date = $this->text($entry, 'BookgDt/Dt') ?? $this->text($entry, 'BookgDt/DtTm') ?? $this->text($entry, 'ValDt/Dt');

            if ($date === null) {
                continue;
            }

            $bookingDate = CarbonImmutable::parse(substr($date, 0, 10));
            $entryReference = $this->text($entry, 'AcctSvcrRef');
            $transactions = $entry->xpath('NtryDtls/TxDtls') ?: [];

            if (count($transactions) <= 1) {
                $details = $transactions[0] ?? null;

                $payments[] = $this->payment(
                    $bookingDate,
                    (float) $this->text($entry, 'Amt'),
                    $details,
                    $details ? ($this->text($details, 'Refs/AcctSvcrRef') ?? $entryReference) : $entryReference,
                    $entry,
                );

                continue;
            }

            // Sammelbuchung: jede Einzelzahlung getrennt zuordnen.
            foreach ($transactions as $index => $details) {
                $amount = $this->text($details, 'Amt') ?? $this->text($details, 'AmtDtls/TxAmt/Amt');

                if ($amount === null) {
                    continue;
                }

                $payments[] = $this->payment(
                    $bookingDate,
                    (float) $amount,
                    $details,
                    $this->text($details, 'Refs/AcctSvcrRef') ?? ($entryReference ? $entryReference.'-'.$index : null),
                    $entry,
                );
            }
        }

        return array_values(array_filter($payments, fn (BankPayment $payment) => $payment->amount > 0));
    }

    private function payment(CarbonImmutable $date, float $amount, ?SimpleXMLElement $details, ?string $reference, SimpleXMLElement $entry): BankPayment
    {
        $remittance = [];

        if ($details) {
            foreach ($details->xpath('RmtInf/Ustrd') ?: [] as $line) {
                $remittance[] = trim((string) $line);
            }

            foreach ($details->xpath('RmtInf/Strd/CdtrRefInf/Ref') ?: [] as $line) {
                $remittance[] = trim((string) $line);
            }
        }

        if ($remittance === []) {
            $remittance[] = (string) $this->text($entry, 'AddtlNtryInf');
        }

        return new BankPayment(
            $date,
            round($amount, 2),
            $details ? ($this->text($details, 'RltdPties/Dbtr/Nm') ?? $this->text($details, 'RltdPties/Dbtr/Pty/Nm')) : null,
            $details ? $this->text($details, 'RltdPties/DbtrAcct/Id/IBAN') : null,
            trim(implode(' ', array_filter($remittance))),
            $reference,
        );
    }

    private function text(SimpleXMLElement $node, string $path): ?string
    {
        $found = $node->xpath($path);

        if (! $found) {
            return null;
        }

        $value = trim((string) $found[0]);

        return $value === '' ? null : $value;
    }
}
