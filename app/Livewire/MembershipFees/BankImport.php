<?php

namespace App\Livewire\MembershipFees;

use App\Enums\Feature;
use App\Models\BankTransaction;
use App\Models\MembershipFeeEntry;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\BankStatements\BankPayment;
use App\Services\BankStatements\CamtParser;
use App\Services\BankStatements\CsvParser;
use App\Services\BankStatements\PaymentBooking;
use App\Services\BankStatements\PaymentMatcher;
use App\Services\CashBookEntries;
use App\Services\MembershipFeePaymentReference;
use App\Services\PlanEntitlements;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Kontoauszug-Abgleich: CAMT.053 oder CSV einlesen, Zahlungen offenen
 * Mitgliedsbeiträgen zuordnen, prüfen und übernehmen (bezahlt + Kassabuch).
 */
class BankImport extends Component
{
    use WithFileUploads;

    public const MAX_KB = 5120;

    /**
     * @var TemporaryUploadedFile|null
     */
    public $statement = null;

    /** upload | mapping | review */
    public string $step = 'upload';

    /** @var list<string> */
    public array $csvHeaders = [];

    /** @var list<list<string>> */
    public array $csvRows = [];

    /** @var array<string, int|null> */
    public array $mapping = [];

    /**
     * Prüfliste.
     *
     * @var list<array{payment: array<string, mixed>, hash: string, confidence: string, entryID: int|null, reason: string, take: bool, known: string|null}>
     */
    public array $rows = [];

    /** Zeile der Prüfliste bzw. ID einer offenen Zahlung, die gerade zugeordnet wird. */
    public ?int $assigningRow = null;

    public ?int $assigningTransaction = null;

    public string $entrySearch = '';

    public function mount(): void
    {
        $this->authorizeAccess(requireFeature: false);
    }

    public function updatedStatement(): void
    {
        $this->authorizeAccess();

        $this->validate([
            'statement' => ['required', 'file', 'max:'.self::MAX_KB, 'mimes:xml,csv,txt'],
        ], [
            'statement.mimes' => 'Bitte einen Kontoauszug als CAMT.053 (.xml) oder CSV-Datei hochladen.',
        ]);

        $content = (string) file_get_contents($this->statement->getRealPath());
        $isXml = str_starts_with(ltrim(preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content), '<');

        try {
            if ($isXml) {
                $this->review(app(CamtParser::class)->parse($content));

                return;
            }

            $csv = app(CsvParser::class)->read($content);
        } catch (InvalidArgumentException $exception) {
            $this->addError('statement', $exception->getMessage());

            return;
        } finally {
            $this->statement = null;
        }

        $this->csvHeaders = $csv['headers'];
        $this->csvRows = $csv['rows'];

        $saved = Setting::current()->bank_csv_mapping;
        $savedFits = is_array($saved) && ($saved['headers'] ?? null) === $this->csvHeaders;

        $this->mapping = $savedFits
            ? $saved['mapping']
            : app(CsvParser::class)->guessMapping($this->csvHeaders, $this->csvRows);

        $this->step = 'mapping';
    }

    public function applyMapping(): void
    {
        $this->authorizeAccess();

        $mapping = collect(CsvParser::FIELDS)
            ->keys()
            ->mapWithKeys(fn (string $field) => [$field => ($this->mapping[$field] ?? '') === '' || ($this->mapping[$field] ?? null) === null ? null : (int) $this->mapping[$field]])
            ->all();

        try {
            $payments = app(CsvParser::class)->payments($this->csvRows, $mapping);
        } catch (InvalidArgumentException $exception) {
            $this->addError('mapping', $exception->getMessage());

            return;
        }

        if ($payments === []) {
            $this->addError('mapping', 'Mit dieser Zuordnung wurden keine Zahlungseingänge gefunden. Bitte Datum- und Betragsspalte prüfen.');

            return;
        }

        Setting::current()->update(['bank_csv_mapping' => ['headers' => $this->csvHeaders, 'mapping' => $mapping]]);

        $this->csvRows = [];
        $this->review($payments);
    }

    /**
     * @param  list<BankPayment>  $payments
     */
    private function review(array $payments): void
    {
        if ($payments === []) {
            $this->addError('statement', 'Der Kontoauszug enthält keine Zahlungseingänge.');
            $this->step = 'upload';

            return;
        }

        $known = BankTransaction::query()
            ->whereIn('import_hash', array_map(fn (BankPayment $payment) => $payment->hash(), $payments))
            ->pluck('status', 'import_hash');

        $fresh = array_values(array_filter($payments, fn (BankPayment $payment) => ! in_array($known[$payment->hash()] ?? null, [BankTransaction::STATUS_MATCHED, BankTransaction::STATUS_IGNORED], true)));
        $matches = app(PaymentMatcher::class)->matchAll($fresh);
        $matchByHash = [];

        foreach ($fresh as $index => $payment) {
            $matchByHash[$payment->hash()] = $matches[$index];
        }

        $this->rows = array_map(function (BankPayment $payment) use ($known, $matchByHash) {
            $match = $matchByHash[$payment->hash()] ?? ['confidence' => PaymentMatcher::NONE, 'entryID' => null, 'reason' => ''];
            $status = $known[$payment->hash()] ?? null;
            $done = in_array($status, [BankTransaction::STATUS_MATCHED, BankTransaction::STATUS_IGNORED], true);

            return [
                'payment' => $payment->toArray(),
                'hash' => $payment->hash(),
                'confidence' => $match['confidence'],
                'entryID' => $done ? null : $match['entryID'],
                'reason' => $match['reason'],
                'take' => ! $done && $match['confidence'] === PaymentMatcher::SURE,
                'known' => $done ? $status : null,
            ];
        }, $payments);

        $this->step = 'review';
    }

    public function toggleTake(int $index): void
    {
        if (isset($this->rows[$index]) && $this->rows[$index]['known'] === null && $this->rows[$index]['entryID'] !== null) {
            $this->rows[$index]['take'] = ! $this->rows[$index]['take'];
        }
    }

    public function startAssign(?int $rowIndex = null, ?int $transactionId = null): void
    {
        $this->assigningRow = $rowIndex;
        $this->assigningTransaction = $transactionId;
        $this->entrySearch = '';
    }

    public function cancelAssign(): void
    {
        $this->reset(['assigningRow', 'assigningTransaction', 'entrySearch']);
    }

    public function chooseEntry(int $entryId): void
    {
        $this->authorizeAccess();

        $entry = app(PaymentMatcher::class)->openEntries()->firstWhere('entryID', $entryId);

        if (! $entry) {
            $this->addError('assign', 'Dieser Beitrag ist nicht mehr offen.');

            return;
        }

        if ($this->assigningRow !== null && isset($this->rows[$this->assigningRow])) {
            $this->rows[$this->assigningRow]['entryID'] = $entry->entryID;
            $this->rows[$this->assigningRow]['confidence'] = PaymentMatcher::SUGGESTION;
            $this->rows[$this->assigningRow]['reason'] = 'Von Hand zugeordnet.';
            $this->rows[$this->assigningRow]['take'] = true;
        }

        if ($this->assigningTransaction !== null) {
            $transaction = BankTransaction::query()->where('status', BankTransaction::STATUS_OPEN)->findOrFail($this->assigningTransaction);
            $notice = app(PaymentBooking::class)->assign($transaction, $entry);
            $this->logImport(collect([$transaction->fresh()]));

            session()->flash($notice ? 'warning' : 'success', $notice ?? 'Zahlung zugeordnet und als bezahlt verbucht.');
            $this->dispatch('membership-fees-updated');
        }

        $this->cancelAssign();
    }

    public function removeAssignment(int $index): void
    {
        if (isset($this->rows[$index]) && $this->rows[$index]['known'] === null) {
            $this->rows[$index]['entryID'] = null;
            $this->rows[$index]['take'] = false;
            $this->rows[$index]['confidence'] = PaymentMatcher::NONE;
            $this->rows[$index]['reason'] = 'Zuordnung entfernt.';
        }
    }

    /**
     * Übernimmt die angehakten Zahlungen; alle übrigen neuen Zahlungen werden
     * als „offen“ gemerkt und können später zugeordnet oder ignoriert werden.
     */
    public function apply(PaymentBooking $booking): void
    {
        $this->authorizeAccess();

        $notices = [];
        $taken = collect();
        $openEntries = app(PaymentMatcher::class)->openEntries()->keyBy('entryID');

        foreach ($this->rows as $row) {
            if ($row['known'] !== null) {
                continue;
            }

            $payment = BankPayment::fromArray($row['payment']);
            $entry = $row['take'] && $row['entryID'] ? $openEntries->get($row['entryID']) : null;

            $notices[] = $booking->applyImport($payment, $entry);

            if ($entry) {
                $taken->push(BankTransaction::query()->where('import_hash', $payment->hash())->first());
            }
        }

        $taken = $taken->filter();
        $this->logImport($taken);

        $remaining = collect($this->rows)->where('known', null)->count() - $taken->count();

        $this->resetImport();

        session()->flash('success', $taken->count().' Zahlung(en) über '.$this->money((float) $taken->sum('amount')).' als bezahlt verbucht'
            .($remaining > 0 ? ', '.$remaining.' weitere unter „Offene Zahlungen“ gemerkt.' : '.'));

        $notices = array_values(array_unique(array_filter($notices)));

        if ($notices !== []) {
            session()->flash('warning', implode(' ', $notices));
        }

        $this->dispatch('membership-fees-updated');
    }

    public function ignoreTransaction(int $transactionId): void
    {
        $this->authorizeAccess();

        BankTransaction::query()
            ->where('status', BankTransaction::STATUS_OPEN)
            ->whereKey($transactionId)
            ->update(['status' => BankTransaction::STATUS_IGNORED]);
    }

    public function ignoreAllOpen(): void
    {
        $this->authorizeAccess();

        BankTransaction::query()
            ->where('status', BankTransaction::STATUS_OPEN)
            ->update(['status' => BankTransaction::STATUS_IGNORED]);

        session()->flash('success', 'Alle offenen Zahlungen wurden ausgeblendet.');
    }

    public function resetImport(): void
    {
        $this->reset(['statement', 'step', 'csvHeaders', 'csvRows', 'mapping', 'rows', 'assigningRow', 'assigningTransaction', 'entrySearch']);
    }

    public function render(CashBookEntries $cashBook): View
    {
        $allowed = $this->featureAllowed();
        $matcher = app(PaymentMatcher::class);
        $openEntries = $allowed && ($this->step === 'review' || $this->assigningRow !== null || $this->assigningTransaction !== null)
            ? $matcher->openEntries()->keyBy('entryID')
            : collect();

        $toTake = collect($this->rows)->filter(fn (array $row) => $row['take'] && $row['entryID'] && $row['known'] === null);

        return view('livewire.membership-fees.bank-import', [
            'allowed' => $allowed,
            'openEntries' => $openEntries,
            'amountOf' => fn (MembershipFeeEntry $entry) => $matcher->amountOf($entry),
            'takeCount' => $toTake->count(),
            'takeSum' => (float) $toTake->sum(fn (array $row) => $row['payment']['amount']),
            'withoutCashBook' => $toTake->filter(fn (array $row) => $cashBook->openYearFor(CarbonImmutable::parse($row['payment']['bookingDate'])) === null)->count(),
            'searchResults' => $this->searchResults($openEntries),
            'openTransactions' => $allowed
                ? BankTransaction::query()->where('status', BankTransaction::STATUS_OPEN)->orderByDesc('booking_date')->limit(100)->get()
                : collect(),
            'fields' => CsvParser::FIELDS,
        ]);
    }

    /**
     * @param  Collection<int, MembershipFeeEntry>  $openEntries
     * @return Collection<int, MembershipFeeEntry>
     */
    private function searchResults(Collection $openEntries): Collection
    {
        if ($this->assigningRow === null && $this->assigningTransaction === null) {
            return collect();
        }

        $search = mb_strtolower(trim($this->entrySearch));
        $references = app(MembershipFeePaymentReference::class);

        return $openEntries
            ->filter(fn (MembershipFeeEntry $entry) => $search === ''
                || str_contains(mb_strtolower($entry->member->name.' '.$entry->member->surname.' '.$entry->member->surname.' '.$entry->member->name), $search)
                || $references->matches($references->for($entry), $search))
            ->sortBy(fn (MembershipFeeEntry $entry) => $entry->member->surname.' '.$entry->member->name.' '.$entry->year?->year)
            ->take(30)
            ->values();
    }

    /**
     * @param  Collection<int, BankTransaction>  $transactions
     */
    private function logImport(Collection $transactions): void
    {
        if ($transactions->isEmpty()) {
            return;
        }

        ActivityLogger::log(
            'fee.bank_import',
            $transactions->count().' Zahlung(en) über '.$this->money((float) $transactions->sum('amount')).' aus dem Kontoauszug als Mitgliedsbeitrag verbucht.',
            'BankTransaction',
            $transactions->first()->transactionID
        );
    }

    private function featureAllowed(): bool
    {
        return app(PlanEntitlements::class)->allows(Feature::BankImport);
    }

    private function authorizeAccess(bool $requireFeature = true): void
    {
        abort_unless(auth()->guard('web')->user()?->canManageMembershipFees(), 403);
        abort_if($requireFeature && ! $this->featureAllowed(), 403);
    }

    private function money(float $amount): string
    {
        return number_format($amount, 2, ',', '.').' €';
    }
}
