<?php

namespace App\Services;

use App\Models\MembershipFeeEntry;
use App\Models\MembershipFeeYear;
use Illuminate\Support\Collection;

/**
 * Stand eines Beitragsjahres für Statusleiste und geführten Versand:
 * wer noch eine Vorschreibung braucht, wer erinnert werden muss, wie viel
 * bezahlt bzw. offen ist.
 */
class MembershipFeeYearStatus
{
    /**
     * Beiträge aktiver Mitglieder mit E-Mail-Adressen und Versandhistorie.
     *
     * @return Collection<int, MembershipFeeEntry>
     */
    public function entries(MembershipFeeYear $year): Collection
    {
        return MembershipFeeEntry::query()
            ->with(['member.emails', 'prescriptions', 'year'])
            ->where('yearID', $year->yearID)
            ->whereHas('member', fn ($query) => $query->where('active', 1))
            ->get();
    }

    public static function hasPrescription(MembershipFeeEntry $entry): bool
    {
        return $entry->prescriptions
            ->where('type', 'prescription')
            ->whereNotNull('sent_at')
            ->isNotEmpty();
    }

    public static function hasEmail(MembershipFeeEntry $entry): bool
    {
        return (bool) $entry->member?->emails->isNotEmpty();
    }

    /**
     * Offene Beiträge ohne Vorschreibung, aufgeteilt nach Versandweg.
     *
     * @param  Collection<int, MembershipFeeEntry>  $entries
     * @return array{email: Collection<int, MembershipFeeEntry>, post: Collection<int, MembershipFeeEntry>}
     */
    public function pendingPrescriptions(Collection $entries): array
    {
        $pending = $entries
            ->filter(fn (MembershipFeeEntry $entry) => $entry->status === 'open' && ! self::hasPrescription($entry));

        return $this->splitByChannel($pending);
    }

    /**
     * Beiträge mit fälliger Erinnerung, aufgeteilt nach Versandweg.
     *
     * @param  Collection<int, MembershipFeeEntry>  $entries
     * @return array{email: Collection<int, MembershipFeeEntry>, post: Collection<int, MembershipFeeEntry>}
     */
    public function dueReminders(Collection $entries): array
    {
        return $this->splitByChannel(
            $entries->filter(fn (MembershipFeeEntry $entry) => $entry->isReminderDue())
        );
    }

    /**
     * Die fünf Schritte der Statusleiste.
     *
     * @param  Collection<int, MembershipFeeEntry>  $entries
     * @return list<array{key: string, label: string, detail: string, done: bool}>
     */
    public function status(MembershipFeeYear $year, Collection $entries): array
    {
        $billable = $entries->whereIn('status', ['open', 'paid']);
        $prescribed = $billable->filter(fn (MembershipFeeEntry $entry) => $entry->status === 'paid' || self::hasPrescription($entry));
        $due = $entries->filter(fn (MembershipFeeEntry $entry) => $entry->isReminderDue())->count();
        $paid = $entries->where('status', 'paid')->count();
        $openAmount = $entries->where('status', 'open')->sum(fn (MembershipFeeEntry $entry) => (float) ($entry->amount ?? $year->default_amount));

        $yearDetail = collect([
            $year->default_amount !== null ? self::money($year->default_amount) : null,
            $year->due_date ? 'fällig '.$year->due_date->format('d.m.') : null,
        ])->filter()->implode(' · ');

        return [
            [
                'key' => 'year',
                'label' => 'Beitragsjahr',
                'detail' => $yearDetail !== '' ? $yearDetail : 'Betrag fehlt',
                'done' => $year->default_amount !== null,
            ],
            [
                'key' => 'prescriptions',
                'label' => 'Vorschreibungen',
                'detail' => $prescribed->count().' von '.$billable->count().' versendet',
                'done' => $billable->isNotEmpty() && $prescribed->count() === $billable->count(),
            ],
            [
                'key' => 'reminders',
                'label' => 'Erinnerungen',
                'detail' => $due > 0 ? $due.' fällig' : 'keine fällig',
                'done' => $due === 0,
            ],
            [
                'key' => 'payments',
                'label' => 'Zahlungen',
                'detail' => $paid.' von '.$billable->count().' bezahlt'.($openAmount > 0 ? ' · '.self::money($openAmount).' offen' : ''),
                'done' => $billable->isNotEmpty() && $entries->where('status', 'open')->isEmpty(),
            ],
            [
                'key' => 'close',
                'label' => 'Abschluss',
                'detail' => $year->active ? 'noch offen' : 'abgeschlossen',
                'done' => ! $year->active,
            ],
        ];
    }

    public static function money(mixed $amount): string
    {
        return number_format((float) $amount, 2, ',', '.').' €';
    }

    /**
     * @param  Collection<int, MembershipFeeEntry>  $entries
     * @return array{email: Collection<int, MembershipFeeEntry>, post: Collection<int, MembershipFeeEntry>}
     */
    private function splitByChannel(Collection $entries): array
    {
        [$email, $post] = $entries->values()->partition(fn (MembershipFeeEntry $entry) => self::hasEmail($entry));

        return ['email' => $email->values(), 'post' => $post->values()];
    }
}
