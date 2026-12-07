<?php

namespace App\Services\BankStatements;

use App\Enums\CashBookEntryType;
use App\Models\BankTransaction;
use App\Models\CashBookEntry;
use App\Models\MembershipFeeEntry;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\CashBookEntries;
use App\Services\MembershipFeePaymentReference;
use App\Services\SepaDebitRuns;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Verbucht bezahlte Mitgliedsbeiträge: setzt den Beitrag auf „bezahlt“,
 * legt die Einnahme im Kassabuch an und nimmt sie beim Zurücksetzen wieder
 * heraus. Genutzt vom Kontoauszug-Abgleich und – sofern eingestellt – beim
 * Abhaken von Hand.
 */
class PaymentBooking
{
    public const METHOD_TRANSFER = 'transfer';

    public function __construct(
        private CashBookEntries $cashBook,
        private MembershipFeePaymentReference $references,
    ) {}

    public function manualPaymentsToCashBook(): bool
    {
        return (bool) Setting::current()->fee_manual_payments_to_cash_book;
    }

    /**
     * Übernimmt eine Zahlung aus dem Kontoauszug. Ohne Beitrag wird sie nur
     * gemerkt (offen bzw. ignoriert). Liefert einen Hinweis, falls die
     * Kassabuch-Buchung nicht möglich war.
     */
    public function applyImport(BankPayment $payment, ?MembershipFeeEntry $entry, string $status = BankTransaction::STATUS_OPEN): ?string
    {
        return DB::transaction(function () use ($payment, $entry, $status) {
            $transaction = BankTransaction::query()->firstOrNew(['import_hash' => $payment->hash()]);

            if ($transaction->exists && $transaction->status === BankTransaction::STATUS_MATCHED) {
                return null;
            }

            $transaction->fill([
                'booking_date' => $payment->bookingDate->toDateString(),
                'amount' => $payment->amount,
                'debtor_name' => $payment->debtorName ? mb_substr($payment->debtorName, 0, 255) : null,
                'debtor_iban' => $payment->debtorIban,
                'debtor_iban_hash' => BankTransaction::ibanHash($payment->debtorIban),
                'remittance' => $payment->remittance,
                'status' => $entry ? BankTransaction::STATUS_MATCHED : $status,
                'entryID' => $entry?->entryID,
                'imported_by' => $transaction->imported_by ?? Auth::guard('web')->id(),
            ])->save();

            if (! $entry) {
                return null;
            }

            return $this->assign($transaction, $entry);
        });
    }

    /**
     * Ordnet eine (früher importierte) Zahlung einem offenen Beitrag zu.
     */
    public function assign(BankTransaction $transaction, MembershipFeeEntry $entry): ?string
    {
        return DB::transaction(function () use ($transaction, $entry) {
            $entry = MembershipFeeEntry::query()->with(['member', 'year'])->lockForUpdate()->findOrFail($entry->entryID);

            if ($entry->status !== 'open') {
                return 'Der Beitrag '.$entry->year?->year.' von '.$entry->member?->full_name.' ist nicht mehr offen.';
            }

            $entry->update([
                'status' => 'paid',
                'paid_at' => $transaction->booking_date,
                'payment_method' => self::METHOD_TRANSFER,
            ]);

            $notice = $this->bookCashEntry($entry, $transaction->booking_date, 'Kontoauszug, Ref. '.$this->references->for($entry));

            $transaction->update([
                'status' => BankTransaction::STATUS_MATCHED,
                'entryID' => $entry->entryID,
                'cashBookEntryID' => $entry->fresh()->cashBookEntryID,
            ]);

            return $notice;
        });
    }

    /**
     * Legt die Einnahme im Kassabuch an, sofern es für das Datum ein offenes
     * Vereinsjahr gibt. Ein Beitrag wird nie doppelt gebucht.
     */
    public function bookCashEntry(MembershipFeeEntry $entry, CarbonInterface $date, ?string $note = null): ?string
    {
        if ($entry->cashBookEntryID !== null && CashBookEntry::query()->whereKey($entry->cashBookEntryID)->exists()) {
            return null;
        }

        $year = $this->cashBook->openYearFor($date);

        if (! $year) {
            return 'Kein offenes Kassabuchjahr für den '.$date->format('d.m.Y').' – der Beitrag wurde abgehakt, aber nicht ins Kassabuch gebucht.';
        }

        $amount = (float) ($entry->amount ?? $entry->year?->default_amount);

        if ($amount <= 0) {
            return null;
        }

        $cashEntry = $this->cashBook->create($year, [
            'type' => CashBookEntryType::Income,
            'date' => $date->toDateString(),
            'amount' => round($amount, 2),
            'description' => mb_strimwidth('Mitgliedsbeitrag '.($entry->year?->year).' – '.$entry->member?->full_name, 0, 255, '…'),
            'category' => SepaDebitRuns::CASH_BOOK_CATEGORY,
            'note' => $note,
        ]);

        $entry->update(['cashBookEntryID' => $cashEntry->cashBookEntryID]);

        return null;
    }

    /**
     * Macht die Verbuchung eines Beitrags rückgängig, wenn er nicht mehr
     * bezahlt ist: zugeordnete Kontoauszug-Zahlungen werden wieder offen und
     * die Kassabuch-Buchung entfernt. In einem abgeschlossenen Vereinsjahr
     * bleibt sie stehen.
     */
    public function revert(MembershipFeeEntry $entry): ?string
    {
        BankTransaction::query()
            ->where('entryID', $entry->entryID)
            ->where('status', BankTransaction::STATUS_MATCHED)
            ->update(['status' => BankTransaction::STATUS_OPEN, 'entryID' => null]);

        if ($entry->cashBookEntryID === null) {
            return null;
        }

        $cashEntry = CashBookEntry::query()->with('year')->find($entry->cashBookEntryID);

        if (! $cashEntry) {
            $entry->update(['cashBookEntryID' => null]);

            return null;
        }

        if ($cashEntry->year?->isClosed()) {
            return 'Die Kassabuch-Buchung #'.$cashEntry->receipt_number.' liegt im abgeschlossenen Vereinsjahr '.$cashEntry->year->name.' – bitte dort von Hand ausgleichen.';
        }

        DB::transaction(function () use ($entry, $cashEntry) {
            $entry->update(['cashBookEntryID' => null]);

            BankTransaction::query()
                ->where('cashBookEntryID', $cashEntry->cashBookEntryID)
                ->update(['cashBookEntryID' => null]);

            $cashEntry->delete();
        });

        ActivityLogger::log(
            'cash-book.delete',
            'Buchung gelöscht: #'.$cashEntry->receipt_number.' '.$cashEntry->description.' (Beitrag nicht mehr bezahlt)',
            'cash_book_entry',
            $cashEntry->cashBookEntryID
        );

        return null;
    }
}
