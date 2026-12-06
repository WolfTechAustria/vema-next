<?php

namespace App\Services\BankStatements;

use App\Models\BankTransaction;
use App\Models\MembershipFeeEntry;
use App\Models\SepaMandate;
use App\Services\MembershipFeePaymentReference;
use Illuminate\Support\Collection;

/**
 * Ordnet eingegangene Zahlungen offenen Mitgliedsbeiträgen zu:
 * sicher über die Zahlungsreferenz, sonst als Vorschlag über eine bekannte
 * IBAN oder den Namen des Auftraggebers – jeweils mit passendem Betrag.
 */
class PaymentMatcher
{
    public const SURE = 'sure';

    public const SUGGESTION = 'suggestion';

    public const NONE = 'none';

    /**
     * @var Collection<int, MembershipFeeEntry>|null
     */
    private ?Collection $openEntries = null;

    /**
     * @var array<string, int>|null IBAN-Fingerabdruck => memberID
     */
    private ?array $knownIbans = null;

    public function __construct(private MembershipFeePaymentReference $references) {}

    /**
     * @param  list<BankPayment>  $payments
     * @return list<array{confidence: string, entryID: int|null, reason: string}>
     */
    public function matchAll(array $payments): array
    {
        $used = [];
        $results = [];

        foreach ($payments as $payment) {
            $result = $this->match($payment, $used);

            if ($result['entryID'] !== null) {
                $used[] = $result['entryID'];
            }

            $results[] = $result;
        }

        return $results;
    }

    /**
     * @param  list<int>  $excludedEntryIds  bereits in diesem Import vergebene Beiträge
     * @return array{confidence: string, entryID: int|null, reason: string}
     */
    public function match(BankPayment $payment, array $excludedEntryIds = []): array
    {
        $entries = $this->openEntries()->reject(fn (MembershipFeeEntry $entry) => in_array($entry->entryID, $excludedEntryIds, true));

        $referencedId = $this->references->parse($payment->remittance);

        if ($referencedId !== null) {
            $entry = $entries->firstWhere('entryID', $referencedId);

            if ($entry && $this->amountOf($entry) === round($payment->amount, 2)) {
                return ['confidence' => self::SURE, 'entryID' => $entry->entryID, 'reason' => 'Zahlungsreferenz und Betrag stimmen.'];
            }

            if ($entry) {
                return ['confidence' => self::SUGGESTION, 'entryID' => $entry->entryID, 'reason' => 'Zahlungsreferenz stimmt, der Betrag weicht ab ('.$this->money($this->amountOf($entry)).' erwartet).'];
            }
        }

        $sameAmount = $entries->filter(fn (MembershipFeeEntry $entry) => $this->amountOf($entry) === round($payment->amount, 2));

        $ibanHash = BankTransaction::ibanHash($payment->debtorIban);
        $memberId = $ibanHash ? ($this->knownIbans()[$ibanHash] ?? null) : null;

        if ($memberId !== null && ($entry = $this->oldest($sameAmount->where('memberID', $memberId)))) {
            return ['confidence' => self::SUGGESTION, 'entryID' => $entry->entryID, 'reason' => 'Bekannte IBAN des Mitglieds, Betrag stimmt.'];
        }

        $haystack = $this->normalize(($payment->debtorName ?? '').' '.$payment->remittance);

        $byName = $sameAmount->filter(function (MembershipFeeEntry $entry) use ($haystack) {
            $name = $this->normalize((string) $entry->member?->name);
            $surname = $this->normalize((string) $entry->member?->surname);

            return $name !== '' && $surname !== ''
                && preg_match('/\b'.preg_quote($surname, '/').'\b/', $haystack)
                && preg_match('/\b'.preg_quote($name, '/').'\b/', $haystack);
        });

        if ($byName->pluck('memberID')->unique()->count() === 1 && ($entry = $this->oldest($byName))) {
            return ['confidence' => self::SUGGESTION, 'entryID' => $entry->entryID, 'reason' => 'Name des Mitglieds und Betrag stimmen.'];
        }

        return ['confidence' => self::NONE, 'entryID' => null, 'reason' => $byName->isNotEmpty() ? 'Mehrere Mitglieder kommen in Frage.' : 'Kein passender offener Beitrag gefunden.'];
    }

    /**
     * Offene Beiträge aller nicht abgeschlossenen Beitragsjahre (ohne laufenden Lastschrift-Einzug).
     *
     * @return Collection<int, MembershipFeeEntry>
     */
    public function openEntries(): Collection
    {
        return $this->openEntries ??= MembershipFeeEntry::query()
            ->with(['member', 'year'])
            ->where('status', 'open')
            ->whereHas('year', fn ($query) => $query->where('active', true))
            ->get()
            ->filter(fn (MembershipFeeEntry $entry) => $entry->member !== null)
            ->values();
    }

    public function amountOf(MembershipFeeEntry $entry): float
    {
        return round((float) ($entry->amount ?? $entry->year?->default_amount), 2);
    }

    /**
     * @param  Collection<int, MembershipFeeEntry>  $entries
     */
    private function oldest(Collection $entries): ?MembershipFeeEntry
    {
        return $entries->sortBy(fn (MembershipFeeEntry $entry) => $entry->year?->year)->first();
    }

    /**
     * @return array<string, int>
     */
    private function knownIbans(): array
    {
        if ($this->knownIbans !== null) {
            return $this->knownIbans;
        }

        $known = BankTransaction::query()
            ->where('status', BankTransaction::STATUS_MATCHED)
            ->whereNotNull('debtor_iban_hash')
            ->with('entry:entryID,memberID')
            ->get()
            ->filter(fn (BankTransaction $transaction) => $transaction->entry !== null)
            ->mapWithKeys(fn (BankTransaction $transaction) => [$transaction->debtor_iban_hash => $transaction->entry->memberID])
            ->all();

        SepaMandate::query()
            ->whereNull('revoked_at')
            ->get()
            ->each(function (SepaMandate $mandate) use (&$known) {
                $hash = BankTransaction::ibanHash($mandate->iban);

                if ($hash) {
                    $known[$hash] ??= $mandate->memberID;
                }
            });

        return $this->knownIbans = $known;
    }

    private function normalize(string $text): string
    {
        $text = strtr(mb_strtolower($text), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'é' => 'e', 'è' => 'e', 'á' => 'a', 'à' => 'a', 'ć' => 'c', 'č' => 'c', 'š' => 's', 'ž' => 'z']);

        return trim(preg_replace('/[^a-z0-9]+/', ' ', $text) ?? '');
    }

    private function money(float $amount): string
    {
        return number_format($amount, 2, ',', '.').' €';
    }
}
