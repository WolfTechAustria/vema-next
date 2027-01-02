<?php

namespace App\Livewire\MembershipFees;

use App\Enums\Feature;
use App\Exceptions\MailQuotaExceededException;
use App\Exports\MembershipFeesExport;
use App\Livewire\Concerns\DescribesMailFailures;
use App\Mail\MembershipFeePrescriptionMail;
use App\Models\Member;
use App\Models\MembershipFeeEntry;
use App\Models\MembershipFeePrescription;
use App\Models\MembershipFeeYear;
use App\Models\Setting;
use App\Models\Template;
use App\Services\ActivityLogger;
use App\Services\BankStatements\PaymentBooking;
use App\Services\ImapSentMailService;
use App\Services\MailQuota;
use App\Services\MembershipFeePaymentReference;
use App\Services\MembershipFeeYearStatus;
use App\Services\PdfLetterheadService;
use App\Services\PlanEntitlements;
use App\Services\SepaDebitRuns;
use App\Services\TemplateRendererService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class Index extends Component
{
    use DescribesMailFailures;

    /**
     * So lange verschickt ein Aufruf beim Sammelversand, dann meldet er den
     * Fortschritt und die Seite ruft den nächsten Abschnitt ab.
     */
    private const BULK_SEND_SECONDS = 4;

    public const TABS = [
        'beitraege' => 'Beiträge',
        'versand' => 'Versand & Erinnerungen',
        'zahlungsabgleich' => 'Zahlungsabgleich',
        'auswertung' => 'Auswertung',
        'einstellungen' => 'Einstellungen',
    ];

    public bool $manualPaymentsToCashBook = false;

    #[Url]
    public string $tab = 'beitraege';

    #[Url]
    public string $statusFilter = 'all';

    #[Url]
    public string $reminderFilter = 'all';

    public int $firstReminderAfterDays = 14;

    public int $reminderIntervalDays = 14;

    public int $maxReminders = 3;

    public bool $showReminderConfirmDialog = false;

    public bool $showResendDialog = false;

    public ?int $resendEntryID = null;

    #[Url]
    public string $emailFilter = 'all';

    public array $selectedEntries = [];

    /**
     * Laufender Sammelversand: offene Beiträge und was bisher geschah.
     *
     * @var array{type: string, queue: list<int>, total: int, sent: list<int>, failures: list<string>, skipped: int, resendEntryID: ?int, logID: ?int, startedAt: string}|null
     */
    #[Locked]
    public ?array $bulkSend = null;

    /**
     * Zuletzt per „✓ Bezahlt“ abgehakter Beitrag – für „Rückgängig“.
     */
    public ?int $lastPaidEntryId = null;

    public bool $showCreateYear = false;

    public ?int $newYear = null;

    public string $newYearName = '';

    public ?string $newYearAmount = null;

    public ?string $newYearDueDate = null;

    public ?string $defaultAmount = null;

    public ?int $yearId = null;

    public string $search = '';

    public function mount(): void
    {
        $year = MembershipFeeYear::query()
            ->orderByDesc('year')
            ->first();

        $this->yearId = $year?->yearID;

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'beitraege';
        }

        $this->manualPaymentsToCashBook = (bool) Setting::current()->fee_manual_payments_to_cash_book;

        $this->updatedYearId();
    }

    /**
     * Nach dem Kontoauszug-Abgleich Statusleiste und Summen neu laden.
     */
    #[On('membership-fees-updated')]
    public function refreshAfterImport(): void {}

    /**
     * Schalter im Tab „Einstellungen“: von Hand abgehakte Beiträge ins Kassabuch buchen.
     */
    public function updatedManualPaymentsToCashBook(bool $value): void
    {
        Setting::current()->update(['fee_manual_payments_to_cash_book' => $value]);

        ActivityLogger::log(
            'fee.settings_updated',
            $value
                ? 'Von Hand abgehakte Mitgliedsbeiträge werden ins Kassabuch gebucht.'
                : 'Von Hand abgehakte Mitgliedsbeiträge werden nicht mehr ins Kassabuch gebucht.',
            'Setting',
            Setting::current()->getKey()
        );

        session()->flash('success', 'Einstellung gespeichert.');
    }

    public function setTab(string $tab): void
    {
        if (array_key_exists($tab, self::TABS)) {
            $this->tab = $tab;
        }
    }

    /**
     * Springt aus der Statusleiste in die Liste der offenen Beiträge.
     */
    public function showOpenEntries(): void
    {
        $this->tab = 'beitraege';
        $this->statusFilter = 'open';
        $this->reminderFilter = 'all';
        $this->emailFilter = 'all';
        $this->search = '';
    }

    /**
     * Wählt alle Beiträge der gefilterten Liste aus – oder hebt die Auswahl
     * auf, wenn sie bereits vollständig ausgewählt sind.
     */
    public function toggleSelectAllFiltered(): void
    {
        $ids = $this->filteredEntries()
            ->pluck('entryID')
            ->map(fn ($id) => (string) $id)
            ->all();

        $this->selectedEntries = array_diff($ids, $this->selectedEntries) === []
            ? []
            : $ids;
    }

    public function markPaid(int $entryId): void
    {
        $this->updateStatus($entryId, 'paid');

        $this->lastPaidEntryId = MembershipFeeEntry::query()
            ->whereKey($entryId)
            ->where('status', 'paid')
            ->exists() ? $entryId : null;
    }

    /**
     * Nimmt das letzte „✓ Bezahlt“ zurück (z. B. nach einem Fehltipp am Handy).
     */
    public function undoMarkPaid(): void
    {
        if ($this->lastPaidEntryId) {
            $this->updateStatus($this->lastPaidEntryId, 'open');
        }

        $this->lastPaidEntryId = null;
    }

    /**
     * Markiert alle ausgewählten offenen Beiträge mit dem heutigen Datum als
     * bezahlt (Beiträge im Lastschrift-Einzug bleiben unberührt).
     */
    public function markSelectedPaid(): void
    {
        if (! $this->selectedYearIsEditable()) {
            session()->flash('error', 'Dieses Beitragsjahr ist abgeschlossen und kann nicht mehr verändert werden.');

            return;
        }

        $entries = MembershipFeeEntry::query()
            ->with(['member', 'year'])
            ->where('yearID', $this->yearId)
            ->whereIn('entryID', $this->selectedEntries)
            ->where('status', 'open')
            ->get()
            ->reject(fn (MembershipFeeEntry $entry) => $entry->isPending())
            ->values();

        if ($entries->isEmpty()) {
            session()->flash('error', 'Unter den ausgewählten Beiträgen ist kein offener.');

            return;
        }

        $booking = app(PaymentBooking::class);
        $bookToCashBook = $booking->manualPaymentsToCashBook();
        $notices = [];

        DB::transaction(function () use ($entries, $booking, $bookToCashBook, &$notices) {
            foreach ($entries as $entry) {
                $entry->update(['status' => 'paid', 'paid_at' => now(), 'payment_method' => null]);

                if ($bookToCashBook) {
                    $notices[] = $booking->bookCashEntry($entry, today());
                }
            }
        });

        $year = $entries->first()->year;

        ActivityLogger::log(
            'fee.entries_marked_paid',
            $entries->count() === 1
                ? 'Beitrag '.$year?->year.' von „'.($entries->first()->member?->full_name ?? 'Unbekannt').'“ wurde als bezahlt markiert.'
                : $entries->count().' Beiträge '.$year?->year.' wurden als bezahlt markiert.',
            'MembershipFeeYear',
            $this->yearId,
            ActivityLogger::created(['members' => $this->memberNames($entries)], ['members' => 'Mitglieder'])
        );

        $this->selectedEntries = [];

        session()->flash('success', $entries->count().' Beitrag/Beiträge als bezahlt markiert.'
            .($bookToCashBook && in_array(null, $notices, true) ? ' Die Einnahmen stehen im Kassabuch.' : ''));

        $this->flashCashBookNotice(array_filter($notices));
    }

    /**
     * Zeigt Hinweise der Kassabuch-Verbuchung (z. B. kein offenes Vereinsjahr) gesammelt an.
     *
     * @param  array<int, string>  $notices
     */
    private function flashCashBookNotice(array $notices): void
    {
        $notices = array_values(array_unique($notices));

        if ($notices !== []) {
            session()->flash('warning', implode(' ', $notices));
        }
    }

    /**
     * Geführter Versand: Vorschreibungen per E-Mail an alle offenen Beiträge,
     * die noch keine Vorschreibung erhalten haben.
     */
    public function sendPendingPrescriptions(MembershipFeeYearStatus $status): void
    {
        $year = $this->selectedYear();

        if (! $year) {
            return;
        }

        $pending = $status->pendingPrescriptions($status->entries($year))['email'];

        if ($pending->isEmpty()) {
            session()->flash('error', 'Es gibt keine offenen Vorschreibungen für den E-Mail-Versand.');

            return;
        }

        $this->startBulkSend('prescription', $pending);
        $this->selectedEntries = [];
    }

    /**
     * Geführter Versand: Vorschreibungen für Mitglieder ohne E-Mail als PDF
     * für den Postversand; der Versand wird je Mitglied festgehalten.
     */
    public function printPendingPrescriptions(MembershipFeeYearStatus $status)
    {
        $year = $this->selectedYear();

        if (! $year) {
            return null;
        }

        $pending = $status->pendingPrescriptions($status->entries($year))['post'];

        if ($pending->isEmpty()) {
            session()->flash('error', 'Es gibt keine offenen Vorschreibungen für den Postversand.');

            return null;
        }

        return redirect()->route('membership-fees.prescriptions.selected', [
            'entries' => $pending->pluck('entryID')->implode(','),
            'post' => 1,
        ]);
    }

    /**
     * Geführter Versand: alle fälligen Erinnerungen per E-Mail.
     */
    public function sendDueReminders(MembershipFeeYearStatus $status): void
    {
        $year = $this->selectedYear();

        if (! $year) {
            return;
        }

        $due = $status->dueReminders($status->entries($year))['email'];

        if ($due->isEmpty()) {
            session()->flash('error', 'Es sind keine Erinnerungen per E-Mail fällig.');

            return;
        }

        $this->startBulkSend('reminder', $due);
        $this->selectedEntries = [];
    }

    /**
     * Geführter Versand: fällige Erinnerungen für Mitglieder ohne E-Mail als PDF.
     */
    public function printDueReminders(MembershipFeeYearStatus $status)
    {
        $year = $this->selectedYear();

        if (! $year) {
            return null;
        }

        $due = $status->dueReminders($status->entries($year))['post'];

        if ($due->isEmpty()) {
            session()->flash('error', 'Es sind keine Erinnerungen für den Postversand fällig.');

            return null;
        }

        return redirect()->route('membership-fees.reminders.selected', [
            'entries' => $due->pluck('entryID')->implode(','),
        ]);
    }

    /**
     * Die aktuell gefilterte Beitragsliste als Excel-Datei.
     */
    public function exportExcel(): ?BinaryFileResponse
    {
        $year = $this->selectedYear();

        if (! $year) {
            return null;
        }

        return Excel::download(
            new MembershipFeesExport($this->filteredEntries()),
            'mitgliedsbeitraege-'.$year->year.'-'.now()->format('Y-m-d').'.xlsx'
        );
    }

    private function selectedYear(): ?MembershipFeeYear
    {
        return $this->yearId ? MembershipFeeYear::find($this->yearId) : null;
    }

    /**
     * Beiträge des gewählten Jahres nach allen Filtern, sortiert nach Namen.
     *
     * @return Collection<int, MembershipFeeEntry>
     */
    public function filteredEntries(): Collection
    {
        if (! $this->yearId) {
            return collect();
        }

        $entries = MembershipFeeEntry::query()
            ->whereHas('member', fn ($query) => $query->where('active', 1))
            ->with(['member', 'member.emails', 'year', 'prescriptions'])
            ->where('yearID', $this->yearId)
            ->when(
                $this->statusFilter !== 'all',
                fn ($query) => $query->where('status', $this->statusFilter)
            )
            ->when($this->search, function ($query) {
                $query->where(function ($query) {
                    $query
                        ->whereHas('member', function ($query) {
                            $query
                                ->where('name', 'like', '%'.$this->search.'%')
                                ->orWhere('surname', 'like', '%'.$this->search.'%');
                        })
                        ->orWhereIn('entryID', $this->entryIdsByReference());
                });
            })
            ->when(
                $this->emailFilter === 'with_email',
                fn ($query) => $query->whereHas('member.emails')
            )
            ->when(
                $this->emailFilter === 'without_email',
                fn ($query) => $query->whereDoesntHave('member.emails')
            )
            ->get()
            ->sortBy(fn ($entry) => ($entry->member?->surname ?? '').' '.($entry->member?->name ?? ''))
            ->values();

        return match ($this->reminderFilter) {
            'none' => $entries
                ->filter(fn ($entry) => $entry->status === 'open' && ! MembershipFeeYearStatus::hasPrescription($entry))
                ->values(),
            'due' => $entries->filter(fn ($entry) => $entry->isReminderDue())->values(),
            'sent' => $entries
                ->filter(fn ($entry) => $entry->prescriptions
                    ->where('type', 'reminder')
                    ->whereNotNull('sent_at')
                    ->isNotEmpty()
                )
                ->values(),
            default => $entries,
        };
    }

    /**
     * Beiträge des gewählten Jahres, deren Zahlungsreferenz zur Suche passt.
     *
     * @return list<int>
     */
    private function entryIdsByReference(): array
    {
        $year = $this->selectedYear();

        if (! $year || ! preg_match('/\d/', $this->search)) {
            return [];
        }

        $references = app(MembershipFeePaymentReference::class);

        return array_values(MembershipFeeEntry::query()
            ->where('yearID', $year->yearID)
            ->pluck('entryID')
            ->map(fn ($entryId) => (int) $entryId)
            ->filter(fn (int $entryId) => $references->matches($references->format((int) $year->year, $entryId), $this->search))
            ->all());
    }

    /**
     * Gehört die gesuchte Zahlungsreferenz zu einem anderen Beitragsjahr?
     */
    private function otherYearOfSearchedReference(): ?MembershipFeeYear
    {
        $entryId = app(MembershipFeePaymentReference::class)->parse($this->search);
        $yearId = $entryId ? MembershipFeeEntry::query()->whereKey($entryId)->value('yearID') : null;

        return $yearId && (int) $yearId !== (int) $this->yearId ? MembershipFeeYear::find((int) $yearId) : null;
    }

    public function downloadSelected()
    {
        if (empty($this->selectedEntries)) {
            $this->addError(
                'selectedEntries',
                'Bitte mindestens einen Beitrag auswählen.'
            );

            return;
        }

        $ids = implode(',', array_map(
            'intval',
            $this->selectedEntries
        ));

        return redirect()->route(
            'membership-fees.prescriptions.selected',
            [
                'entries' => $ids,
            ]
        );
    }

    /**
     * Briefe für ausgewählte Mitglieder, auch wenn sie eine E-Mail-Adresse
     * haben (z. B. weil diese abgelehnt wird). Gelten als per Post versendet.
     */
    public function printSelectedForPost(): void
    {
        $entryIds = MembershipFeeEntry::query()
            ->whereIn('entryID', $this->selectedEntries)
            ->where('status', 'open')
            ->pluck('entryID');

        if ($entryIds->isEmpty()) {
            $this->addError('selectedEntries', 'Keine offenen Beiträge ausgewählt.');

            return;
        }

        $this->selectedEntries = [];

        $this->redirectRoute('membership-fees.prescriptions.selected', [
            'entries' => $entryIds->implode(','),
            'post' => 1,
        ]);
    }

    public function requestSelectedReminders(): void
    {
        $summary = $this->reminderSelectionSummary();

        if ($summary['sendable'] === 0) {
            session()->flash(
                'error',
                'Keine ausgewählten Beiträge können erinnert werden.'
            );

            return;
        }

        $this->showReminderConfirmDialog = true;
    }

    public function selectAllOpen(): void
    {
        if (! $this->yearId) {
            return;
        }

        $this->selectedEntries = MembershipFeeEntry::query()
            ->where('yearId', $this->yearId)
            ->where('status', 'open')
            ->whereHas('member', fn ($query) => $query->where('active', 1)
            )
            ->when(
                $this->emailFilter === 'with_email',
                fn ($query) => $query->whereHas('member.emails')
            )
            ->when(
                $this->emailFilter === 'without_email',
                fn ($query) => $query->whereDoesntHave('member.emails')
            )
            ->pluck('entryID')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    public function countSelectedWithEmail(): int
    {
        if (empty($this->selectedEntries)) {
            return 0;
        }

        return MembershipFeeEntry::query()
            ->whereIn('entryID', $this->selectedEntries)
            ->whereHas('member.emails')
            ->count();
    }

    public function sendSelectedByEmail(): void
    {
        $entries = MembershipFeeEntry::query()
            ->with(['member.emails', 'prescriptions'])
            ->whereIn('entryID', $this->selectedEntries)
            ->whereHas('member.emails')
            ->get();

        if ($entries->isEmpty()) {
            $this->addError(
                'selectedEntries',
                'Keine ausgewählten Mitglieder mit E-Mail-Adresse vorhanden.'
            );

            return;
        }

        // Hat jemand schon eine Vorschreibung, endet der Versand dort mit einer Rückfrage.
        $alreadySent = $entries->first(fn (MembershipFeeEntry $entry) => MembershipFeeYearStatus::hasPrescription($entry));

        $this->startBulkSend(
            'prescription',
            $entries->takeUntil(fn (MembershipFeeEntry $entry) => $entry === $alreadySent),
            resendEntryID: $alreadySent?->entryID,
        );
    }

    /**
     * @param  Collection<int, MembershipFeeEntry>  $entries
     */
    private function startBulkSend(string $type, Collection $entries, int $skipped = 0, ?int $resendEntryID = null): void
    {
        // Vor dem ersten Versand: reicht das E-Mail-Kontingent für alle?
        app(MailQuota::class)->ensureAvailable($entries->count());

        Template::query()
            ->where('key', $type === 'reminder' ? 'membership_fee_reminder' : 'membership_fee_prescription')
            ->where('active', true)
            ->firstOrFail();

        $this->bulkSend = [
            'type' => $type,
            'queue' => array_values($entries->map(fn (MembershipFeeEntry $entry) => (int) $entry->entryID)->all()),
            'total' => $entries->count(),
            'sent' => [],
            'failures' => [],
            'skipped' => $skipped,
            'resendEntryID' => $resendEntryID,
            'logID' => null,
            'startedAt' => now()->toDateTimeString(),
        ];

        $this->continueBulkSend();
    }

    /**
     * Nächster Abschnitt des Sammelversands; die Seite ruft das so lange auf,
     * bis alles versendet ist.
     */
    public function continueBulkSend(): void
    {
        if ($this->bulkSend === null) {
            return;
        }

        try {
            // Nie zwei Abschnitte gleichzeitig, auch nicht aus zwei Fenstern.
            Cache::lock('fee-bulk-send', 120)->block(20, fn () => $this->sendNextFromQueue());
        } catch (MailQuotaExceededException $exception) {
            $this->finishBulkSend();
            session()->flash('error', $exception->getMessage());

            return;
        }

        if ($this->bulkSend['queue'] === []) {
            $this->finishBulkSend();
        }
    }

    public function stopBulkSend(): void
    {
        if ($this->bulkSend !== null) {
            $this->finishBulkSend();
        }
    }

    private function sendNextFromQueue(): void
    {
        $type = $this->bulkSend['type'];
        $stopAt = now()->addSeconds(self::BULK_SEND_SECONDS);
        $sentBefore = count($this->bulkSend['sent']);

        try {
            while ($this->bulkSend['queue'] !== [] && now()->lt($stopAt)) {
                $entry = MembershipFeeEntry::query()
                    ->with('prescriptions')
                    ->find($this->bulkSend['queue'][0]);

                // Frisch geprüft: nach einer Unterbrechung oder in einem zweiten Fenster ist die Mail vielleicht schon draußen.
                if ($entry && $this->stillToSend($entry, $type)) {
                    $failure = $this->trySendPrescription(
                        $entry,
                        $type,
                        $type === 'reminder' ? ((int) $entry->prescriptions->where('type', 'reminder')->max('reminder_level')) + 1 : null,
                    );

                    if ($failure === null) {
                        $this->bulkSend['sent'][] = $entry->entryID;
                    } else {
                        $this->bulkSend['failures'][] = $failure;
                    }
                } elseif ($entry?->prescriptions->where('type', $type)->where('sent_at', '>=', $this->bulkSend['startedAt'])->isNotEmpty()) {
                    $this->bulkSend['sent'][] = $entry->entryID;
                }

                array_shift($this->bulkSend['queue']);
            }
        } finally {
            if (count($this->bulkSend['sent']) > $sentBefore) {
                $this->bulkSend['logID'] = $this->logDispatch(
                    $type === 'reminder' ? 'fee.reminders_sent' : 'fee.prescriptions_sent',
                    MembershipFeeEntry::query()->whereKey($this->bulkSend['sent'])->get(),
                    $this->bulkSend['logID'],
                );
            }
        }
    }

    private function stillToSend(MembershipFeeEntry $entry, string $type): bool
    {
        return $type === 'reminder'
            ? $entry->isReminderDue()
            : ! MembershipFeeYearStatus::hasPrescription($entry);
    }

    private function finishBulkSend(): void
    {
        $result = $this->bulkSend;
        $this->bulkSend = null;

        // Versendetes abwählen, damit ein weiterer Versand nur den Rest umfasst.
        $this->selectedEntries = array_values(array_diff(
            array_map(strval(...), $this->selectedEntries),
            array_map(strval(...), $result['sent']),
        ));

        if ($result['resendEntryID'] !== null && $result['queue'] === []) {
            $this->resendEntryID = $result['resendEntryID'];
            $this->showResendDialog = true;
        }

        $sent = count($result['sent']);

        if ($result['type'] === 'reminder') {
            session()->flash('success', $sent.' Erinnerung(en) wurden versendet.'
                .($result['skipped'] > 0
                    ? ' '.$result['skipped'].' Beitrag/Beiträge wurden übersprungen, da noch keine Vorschreibung versendet wurde.'
                    : ''));
        } elseif ($sent > 0) {
            session()->flash('success', $sent.' Beitragsvorschreibung(en) wurden per E-Mail versendet.');
        }

        $this->flashDispatchProblems($result['failures'], count($result['queue']));
    }

    /**
     * Verschickt eine Vorschreibung oder Erinnerung. Scheitert sie, wird das
     * protokolliert und der Grund samt Mitglied zurückgegeben, damit eine
     * abgelehnte Adresse den übrigen Versand nicht aufhält.
     */
    private function trySendPrescription(
        MembershipFeeEntry $entry,
        string $type = 'prescription',
        ?int $reminderLevel = null
    ): ?string {
        try {
            $this->sendSinglePrescription($entry->entryID, $type, $reminderLevel);
        } catch (MailQuotaExceededException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return ($entry->member->full_name ?? 'Unbekannt').$this->mailFailureReason($exception);
        }

        return null;
    }

    /**
     * @param  array<int, string>  $failures
     */
    private function flashDispatchProblems(array $failures, int $remaining = 0): void
    {
        $messages = [];

        if ($failures !== []) {
            $messages[] = 'Nicht versendet an: '.implode(', ', $failures)
                .'. Diese Beiträge bleiben offen. Bitte die E-Mail-Adresse prüfen oder den Brief per Post schicken.';
        }

        if ($remaining > 0) {
            $messages[] = 'Versand angehalten, noch '.$remaining.' offen. Beim nächsten Start geht es mit dem Rest weiter, niemand bekommt die E-Mail doppelt.';
        }

        if ($messages !== []) {
            session()->flash('warning', implode(' ', $messages));
        }
    }

    public function sendSelectedReminders(): void
    {
        $this->showReminderConfirmDialog = false;

        $entries = MembershipFeeEntry::query()
            ->with([
                'member.emails',
                'prescriptions',
                'year',
            ])
            ->whereIn('entryID', $this->selectedEntries)
            ->where('status', 'open')
            ->whereHas('member.emails')
            ->get();

        if ($entries->isEmpty()) {
            session()->flash(
                'error',
                'Keine offenen ausgewählten Beiträge mit E-Mail-Adresse gefunden.'
            );

            return;
        }

        [$due, $skipped] = $entries->partition(fn (MembershipFeeEntry $entry) => $entry->isReminderDue());

        $this->startBulkSend('reminder', $due, $skipped->count());
    }

    public function downloadSelectedReminders()
    {
        if (empty($this->selectedEntries)) {
            $this->addError(
                'selectedEntries',
                'Bitte mindestens einen Beitrag auswählen.'
            );

            return;
        }

        $ids = implode(',', array_map(
            'intval',
            $this->selectedEntries
        ));

        return redirect()->route(
            'membership-fees.reminders.selected',
            [
                'entries' => $ids,
            ]
        );
    }

    public function selectAllDueReminders(): void
    {
        if (! $this->yearId) {
            return;
        }

        $entries = MembershipFeeEntry::query()
            ->with([
                'member.emails',
                'prescriptions',
                'year',
            ])
            ->where('yearID', $this->yearId)
            ->where('status', 'open')
            ->whereHas('member', fn ($query) => $query->where('active', 1)
            )
            ->whereHas('member.emails')
            ->get();

        $this->selectedEntries = $entries
            ->filter(fn ($entry) => $entry->isReminderDue())
            ->pluck('entryID')
            ->map(fn ($id) => (string) $id)
            ->values()
            ->all();
    }

    public function reminderSelectionSummary(): array
    {
        if (empty($this->selectedEntries)) {
            return [
                'selected' => 0,
                'sendable' => 0,
                'skipped' => 0,
            ];
        }

        $entries = MembershipFeeEntry::query()
            ->with([
                'member.emails',
                'prescriptions',
            ])
            ->whereIn('entryID', $this->selectedEntries)
            ->where('status', 'open')
            ->get();

        $sendable = 0;
        $skipped = 0;

        foreach ($entries as $entry) {
            $hasEmail = $entry->member?->emails?->isNotEmpty();

            $hasPrescription = $entry->prescriptions
                ->where('type', 'prescription')
                ->whereNotNull('sent_at')
                ->isNotEmpty();

            if ($hasEmail && $hasPrescription) {
                $sendable++;
            } else {
                $skipped++;
            }
        }

        return [
            'selected' => count($this->selectedEntries),
            'sendable' => $sendable,
            'skipped' => $skipped,
        ];
    }

    public function requestEmailSend(int $entryID): void
    {
        $alreadySent = MembershipFeePrescription::query()
            ->where('entryID', $entryID)
            ->where('type', 'prescription')
            ->whereNotNull('sent_at')
            ->latest('sent_at')
            ->first();

        if ($alreadySent) {
            $this->resendEntryID = $entryID;
            $this->showResendDialog = true;

            return;
        }

        $entry = MembershipFeeEntry::query()->findOrFail($entryID);
        $failure = $this->trySendPrescription($entry);

        if ($failure !== null) {
            $this->flashDispatchProblems([$failure]);

            return;
        }

        $this->logDispatch('fee.prescriptions_sent', collect([$entry]));
    }

    private function sendSinglePrescription(
        int $entryID,
        string $type = 'prescription',
        ?int $reminderLevel = null
    ): void {
        $entry = MembershipFeeEntry::query()
            ->with([
                'member',
                'member.emails',
                'year',
                'prescriptions',
            ])
            ->findOrFail($entryID);

        $member = $entry->member;
        $year = $entry->year;

        $email = $member->emails->first()?->email;

        if (! $email) {
            throw new \RuntimeException(
                'Für dieses Mitglied ist keine E-Mail-Adresse hinterlegt.'
            );
        }

        $templateKey = $type === 'reminder'
            ? 'membership_fee_reminder'
            : 'membership_fee_prescription';

        $template = Template::query()
            ->where('key', $templateKey)
            ->where('active', true)
            ->firstOrFail();

        $renderer = app(TemplateRendererService::class);

        $amount = $entry->amount
            ?? $year->default_amount;

        $body = $type === 'reminder'
            ? $renderer->membershipFeeReminder(
                $template,
                $entry,
                $reminderLevel ?? 1
            )
            : $renderer->membershipFeePrescription(
                $template,
                $entry
            );

        $pdf = Pdf::loadView(
            'pdf.membership-fee-prescription',
            [
                'entry' => $entry,
                'member' => $member,
                'year' => $year,
                'amount' => $amount,
                'email' => $email,
                'template' => $template,
                'body' => $body,
                'reminderLevel' => $reminderLevel,
            ]
        )->setPaper('a4', 'portrait');

        $finalPdf = app(PdfLetterheadService::class)
            ->applyClubLetterhead($pdf->output());

        $filename =
            'Mitgliedsbeitrag_'
            .$year->year
            .'_'
            .$member->surname
            .'_'
            .$member->memberID
            .'.pdf';

        $storagePath =
            'membership-fees/'
            .$year->year
            .'/'
            .$member->memberID
            .'/'
            .now()->format('Ymd_His')
            .'_'
            .$filename;

        Storage::disk('local')->put(
            $storagePath,
            $finalPdf
        );

        $mail = new MembershipFeePrescriptionMail(
            memberName: trim(
                $member->name.' '.$member->surname
            ),
            year: (int) $year->year,
            pdfContent: $finalPdf,
            pdfFilename: $filename,
            type: $type,
            reminderLevel: $reminderLevel,
            paymentReference: app(MembershipFeePaymentReference::class)->for($entry),
            clubIban: $entry->member?->activeSepaMandate && app(PlanEntitlements::class)->allows(Feature::SepaDirectDebit)
                ? null
                : Setting::current()->iban,
            subjectLine: $renderer->membershipFeeSubject($template, $entry, $reminderLevel),
        );

        try {
            $rawMessage = Mail::to($email)->send($mail)?->getSymfonySentMessage()->toString();
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storagePath);

            throw $exception;
        }

        // Sofort festhalten: Bricht danach etwas ab, darf niemand die Mail doppelt bekommen.
        MembershipFeePrescription::create([
            'entryID' => $entry->entryID,
            'memberID' => $member->memberID,
            'yearID' => $year->yearID,

            'type' => $type,
            'reminder_level' => $reminderLevel,

            'file_path' => $storagePath,
            'file_name' => $filename,

            'sent_to' => $email,
            'sent_at' => now(),
        ]);

        if ($rawMessage) {
            try {
                app(ImapSentMailService::class)->append(
                    $rawMessage
                );
            } catch (Throwable $imapException) {

                \Log::warning(
                    'Beitragsvorschreibung/Erinnerung wurde versendet, konnte aber nicht im IMAP-Gesendet-Ordner gespeichert werden.',
                    [
                        'entryID' => $entry->entryID,
                        'memberID' => $member->memberID,
                        'error' => $imapException->getMessage(),
                    ]
                );
            }
        }
    }

    public function resendAsPrescription(): void
    {
        if (! $this->resendEntryID) {
            return;
        }

        $entry = MembershipFeeEntry::query()->findOrFail($this->resendEntryID);
        $failure = $this->trySendPrescription($entry);

        $this->showResendDialog = false;
        $this->resendEntryID = null;

        if ($failure !== null) {
            $this->flashDispatchProblems([$failure]);

            return;
        }

        $this->logDispatch('fee.prescriptions_sent', collect([$entry]));

        session()->flash(
            'success',
            'Die Beitragsvorschreibung wurde erneut versendet.'
        );
    }

    public function sendAsReminder(): void
    {
        if (! $this->resendEntryID) {
            return;
        }

        $nextLevel = MembershipFeePrescription::query()
            ->where('entryID', $this->resendEntryID)
            ->where('type', 'reminder')
            ->max('reminder_level');

        $nextLevel = ($nextLevel ?? 0) + 1;

        $entry = MembershipFeeEntry::query()->findOrFail($this->resendEntryID);
        $failure = $this->trySendPrescription($entry, 'reminder', $nextLevel);

        $this->showResendDialog = false;
        $this->resendEntryID = null;

        if ($failure !== null) {
            $this->flashDispatchProblems([$failure]);

            return;
        }

        $this->logDispatch('fee.reminders_sent', collect([$entry]));

        session()->flash(
            'success',
            'Die '
            .$nextLevel
            .'. Erinnerung wurde versendet.'
        );
    }

    public function clearSelection(): void
    {
        $this->selectedEntries = [];
    }

    public function updatedYearId(): void
    {
        $year = MembershipFeeYear::find($this->yearId);

        $this->defaultAmount = $year?->default_amount !== null
            ? number_format((float) $year->default_amount, 2, ',', '')
            : null;

        $this->selectedEntries = [];

        if ($year) {
            $this->firstReminderAfterDays = (int) $year->first_reminder_after_days;
            $this->reminderIntervalDays = (int) $year->reminder_interval_days;
            $this->maxReminders = (int) $year->max_reminders;
        }
    }

    public function createYear(): void
    {
        $validated = $this->validate([
            'newYear' => ['required', 'integer', 'min:2000', 'max:2100', 'unique:tb_membership_fee_years,year'],
            'newYearName' => ['required', 'string', 'max:150'],
            'newYearAmount' => ['required'],
            'newYearDueDate' => ['nullable', 'date'],
        ]);

        $normalizedAmount = str_replace(',', '.', (string) $validated['newYearAmount']);

        if (! is_numeric($normalizedAmount)) {
            $this->addError('newYearAmount', 'Bitte einen gültigen Betrag eingeben.');

            return;
        }

        $year = DB::transaction(function () use ($validated, $normalizedAmount) {
            $year = MembershipFeeYear::create([
                'year' => $validated['newYear'],
                'name' => $validated['newYearName'],
                'default_amount' => round((float) $normalizedAmount, 2),
                'due_date' => $validated['newYearDueDate'] ?: null,
                'active' => true,
            ]);

            $members = Member::query()
                ->where('active', 1)
                ->get();

            foreach ($members as $member) {
                MembershipFeeEntry::create([
                    'yearID' => $year->yearID,
                    'memberID' => $member->memberID,
                    'amount' => $year->default_amount,
                    'status' => 'open',
                    'paid_at' => null,
                    'note' => null,
                ]);
            }

            return $year;
        });

        $year->refresh();

        ActivityLogger::log(
            'fee.year_created',
            'Beitragsjahr '.$year->year.' „'.$year->display_name.'“ wurde mit '.$year->entries()->count().' Beiträgen angelegt.',
            'MembershipFeeYear',
            $year->yearID,
            ActivityLogger::created($this->yearSnapshot($year), self::YEAR_ACTIVITY_LABELS)
        );

        $this->yearId = $year->yearID;
        $this->updatedYearId();

        $this->reset([
            'showCreateYear',
            'newYear',
            'newYearName',
            'newYearAmount',
            'newYearDueDate',
        ]);

        session()->flash('success', 'Beitragsjahr wurde angelegt.');
    }

    public function toggleYearActive(): void
    {
        if (! $this->yearId) {
            return;
        }

        $year = MembershipFeeYear::findOrFail($this->yearId);

        $year->active = ! $year->active;
        $year->save();

        ActivityLogger::log(
            $year->active ? 'fee.year_reopened' : 'fee.year_closed',
            'Beitragsjahr '.$year->year.' wurde '.($year->active ? 'wieder geöffnet.' : 'abgeschlossen.'),
            'MembershipFeeYear',
            $year->yearID
        );

        session()->flash(
            'success',
            $year->active
                ? 'Beitragsjahr wurde wieder geöffnet.'
                : 'Beitragsjahr wurde abgeschlossen.'
        );
    }

    protected function selectedYearIsEditable(): bool
    {
        if (! $this->yearId) {
            return false;
        }

        return (bool) MembershipFeeYear::whereKey($this->yearId)
            ->value('active');
    }

    public function saveDefaultAmount(): void
    {
        if (! $this->selectedYearIsEditable()) {
            session()->flash(
                'error',
                'Dieses Beitragsjahr ist abgeschlossen und kann nicht mehr verändert werden.'
            );

            return;
        }

        if (! $this->yearId) {
            return;
        }

        $normalized = str_replace(',', '.', (string) $this->defaultAmount);

        if (! is_numeric($normalized)) {
            $this->addError(
                'defaultAmount',
                'Bitte einen gültigen Betrag eingeben.'
            );

            return;
        }

        $year = MembershipFeeYear::findOrFail($this->yearId);
        $before = $this->yearSnapshot($year);

        $year->default_amount = round((float) $normalized, 2);
        $year->save();

        $changes = ActivityLogger::changes($before, $this->yearSnapshot($year->fresh()), self::YEAR_ACTIVITY_LABELS);

        if ($changes !== []) {
            ActivityLogger::log(
                'fee.default_amount_updated',
                'Standardbetrag für das Beitragsjahr '.$year->year.' wurde geändert.',
                'MembershipFeeYear',
                $year->yearID,
                $changes
            );
        }

        session()->flash(
            'success',
            'Standardbeitrag wurde gespeichert.'
        );
    }

    public function applyDefaultAmount(): void
    {
        if (! $this->selectedYearIsEditable()) {
            session()->flash(
                'error',
                'Dieses Beitragsjahr ist abgeschlossen und kann nicht mehr verändert werden.'
            );

            return;
        }

        if (! $this->yearId) {
            return;
        }

        $year = MembershipFeeYear::findOrFail($this->yearId);

        if ($year->default_amount === null) {
            $this->addError(
                'defaultAmount',
                'Bitte zuerst einen Standardbetrag festlegen.'
            );

            return;
        }

        $changedEntries = MembershipFeeEntry::query()
            ->with('member')
            ->where('yearID', $year->yearID)
            ->where('status', 'open')
            ->whereHas('member', fn ($query) => $query->where('active', 1)
            )
            ->get()
            ->filter(fn ($entry) => $entry->amount !== $year->default_amount);

        MembershipFeeEntry::query()
            ->where('yearID', $year->yearID)
            ->where('status', 'open')
            ->whereHas('member', fn ($query) => $query->where('active', 1)
            )
            ->update([
                'amount' => $year->default_amount,
            ]);

        if ($changedEntries->isNotEmpty()) {
            ActivityLogger::log(
                'fee.default_amount_applied',
                'Standardbetrag '.$this->formatAmount($year->default_amount).' wurde im Beitragsjahr '.$year->year.' auf '.$changedEntries->count().' offene Beiträge angewendet.',
                'MembershipFeeYear',
                $year->yearID,
                ActivityLogger::created(
                    ['amount' => $this->formatAmount($year->default_amount), 'members' => $this->memberNames($changedEntries)],
                    ['amount' => 'Betrag', 'members' => 'Mitglieder']
                )
            );
        }

        session()->flash(
            'success',
            'Standardbetrag wurde auf alle offenen Beiträge angewendet.'
        );
    }

    public function updateStatus(int $entryId, string $status): void
    {
        if (! $this->selectedYearIsEditable()) {
            session()->flash(
                'error',
                'Dieses Beitragsjahr ist abgeschlossen und kann nicht mehr verändert werden.'
            );

            return;
        }

        if (! in_array($status, ['open', 'paid', 'exempt'], true)) {
            return;
        }

        $entry = MembershipFeeEntry::query()
            ->whereKey($entryId)
            ->where('yearID', $this->yearId)
            ->firstOrFail();

        if ($entry->isPending()) {
            session()->flash(
                'error',
                'Dieser Beitrag ist im Lastschrift-Einzug. Bitte den Lauf unter „SEPA-Lastschrift“ bestätigen oder verwerfen.'
            );

            return;
        }

        $before = $this->entrySnapshot($entry);
        $wasPaid = $entry->status === 'paid';

        $entry->status = $status;

        if ($status === 'paid') {
            $entry->paid_at = $entry->paid_at ?? now();
        } else {
            $entry->paid_at = null;
            $entry->payment_method = null;
        }

        $entry->save();

        $booking = app(PaymentBooking::class);

        if ($status === 'paid' && ! $wasPaid && $booking->manualPaymentsToCashBook()) {
            $this->flashCashBookNotice(array_filter([$booking->bookCashEntry($entry->load(['member', 'year']), $entry->paid_at)]));
        } elseif ($status !== 'paid') {
            $this->flashCashBookNotice(array_filter([$booking->revert($entry)]));
        }

        $this->logEntryUpdate($entry, $before, match ($status) {
            'paid' => 'wurde als bezahlt markiert.',
            'exempt' => 'wurde als befreit markiert.',
            default => 'wurde wieder auf offen gesetzt.',
        });
    }

    public function saveReminderSettings(): void
    {
        $year = MembershipFeeYear::findOrFail(
            $this->yearId
        );

        $this->validate([
            'firstReminderAfterDays' => [
                'required',
                'integer',
                'min:0',
            ],
            'reminderIntervalDays' => [
                'required',
                'integer',
                'min:1',
            ],
            'maxReminders' => [
                'required',
                'integer',
                'min:1',
                'max:10',
            ],
        ]);

        $before = $year->only(array_keys(self::REMINDER_ACTIVITY_LABELS));

        $year->update([
            'first_reminder_after_days' => $this->firstReminderAfterDays,

            'reminder_interval_days' => $this->reminderIntervalDays,

            'max_reminders' => $this->maxReminders,
        ]);

        $changes = ActivityLogger::changes(
            $before,
            $year->fresh()->only(array_keys(self::REMINDER_ACTIVITY_LABELS)),
            self::REMINDER_ACTIVITY_LABELS
        );

        if ($changes !== []) {
            ActivityLogger::log(
                'fee.reminder_settings_updated',
                'Erinnerungseinstellungen für das Beitragsjahr '.$year->year.' wurden geändert.',
                'MembershipFeeYear',
                $year->yearID,
                $changes
            );
        }

        session()->flash(
            'success',
            'Erinnerungseinstellungen wurden gespeichert.'
        );
    }

    public function updateAmount(int $entryId, $amount): void
    {
        if (! $this->selectedYearIsEditable()) {
            session()->flash(
                'error',
                'Dieses Beitragsjahr ist abgeschlossen und kann nicht mehr verändert werden.'
            );

            return;
        }

        $entry = MembershipFeeEntry::findOrFail($entryId);
        $before = $this->entrySnapshot($entry);

        if ($amount === '' || $amount === null) {
            $entry->amount = null;
            $entry->save();

            $this->logEntryUpdate($entry, $before, 'wurde geändert.');

            return;
        }

        $normalized = str_replace(',', '.', (string) $amount);

        if (! is_numeric($normalized)) {
            return;
        }

        $entry->amount = round((float) $normalized, 2);
        $entry->save();

        $this->logEntryUpdate($entry, $before, 'wurde geändert.');
    }

    /**
     * @var array<string, string>
     */
    private const YEAR_ACTIVITY_LABELS = [
        'year' => 'Jahr',
        'name' => 'Bezeichnung',
        'default_amount' => 'Standardbetrag',
        'due_date' => 'Fälligkeit',
    ];

    /**
     * @var array<string, string>
     */
    private const REMINDER_ACTIVITY_LABELS = [
        'first_reminder_after_days' => 'Erste Erinnerung nach Tagen',
        'reminder_interval_days' => 'Abstand zwischen Erinnerungen',
        'max_reminders' => 'Maximale Erinnerungen',
    ];

    /**
     * @var array<string, string>
     */
    private const ENTRY_ACTIVITY_LABELS = [
        'amount' => 'Betrag',
        'status' => 'Status',
        'paid_at' => 'Bezahlt am',
    ];

    /**
     * Texte der Protokolleinträge für Versand und Druck.
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    private const DISPATCH_ACTIVITY_TEXTS = [
        'fee.prescriptions_sent' => ['Beitragsvorschreibung', 'Beitragsvorschreibungen', 'per E-Mail versendet'],
        'fee.reminders_sent' => ['Erinnerung', 'Erinnerungen', 'per E-Mail versendet'],
    ];

    /**
     * @return array{year: int, name: ?string, default_amount: ?string, due_date: mixed}
     */
    private function yearSnapshot(MembershipFeeYear $year): array
    {
        return [
            'year' => $year->year,
            'name' => $year->name,
            'default_amount' => $this->formatAmount($year->default_amount),
            'due_date' => $year->due_date,
        ];
    }

    /**
     * @return array{amount: ?string, status: string, paid_at: ?string}
     */
    private function entrySnapshot(MembershipFeeEntry $entry): array
    {
        return [
            'amount' => $this->formatAmount($entry->amount),
            'status' => match ($entry->status) {
                'paid' => 'Bezahlt',
                'exempt' => 'Befreit',
                'open' => 'Offen',
                default => (string) $entry->status,
            },
            'paid_at' => $entry->paid_at?->format('d.m.Y'),
        ];
    }

    /**
     * Ein Eintrag je Inline-Änderung; nichts, wenn sich nichts geändert hat.
     *
     * @param  array<string, mixed>  $before
     */
    private function logEntryUpdate(MembershipFeeEntry $entry, array $before, string $what): void
    {
        $entry = $entry->fresh(['member', 'year']);

        $changes = ActivityLogger::changes($before, $this->entrySnapshot($entry), self::ENTRY_ACTIVITY_LABELS);

        if ($changes === []) {
            return;
        }

        ActivityLogger::log(
            'fee.entry_updated',
            'Beitrag '.$entry->year?->year.' von „'.($entry->member?->full_name ?? 'Unbekannt').'“ '.$what,
            'MembershipFeeEntry',
            $entry->entryID,
            $changes
        );
    }

    /**
     * Ein zusammenfassender Eintrag je Versand, nicht einer je Mitglied.
     *
     * @param  Collection<int, MembershipFeeEntry>  $entries
     */
    /**
     * @param  Collection<int, MembershipFeeEntry>  $entries
     * @param  ?int  $continues  Eintrag eines laufenden Sammelversands, der ergänzt wird
     */
    private function logDispatch(string $action, Collection $entries, ?int $continues = null): ?int
    {
        if ($entries->isEmpty()) {
            return null;
        }

        $entries = MembershipFeeEntry::query()
            ->with(['member', 'year'])
            ->whereKey($entries->pluck('entryID'))
            ->get();

        [$singular, $plural, $channel] = self::DISPATCH_ACTIVITY_TEXTS[$action];

        $years = $entries->pluck('year.year')->filter()->unique()->sort()->implode(', ');
        $yearIds = $entries->pluck('yearID')->unique();

        $description = $entries->count() === 1
            ? $singular.' '.$years.' wurde an „'.($entries->first()->member?->full_name ?? 'Unbekannt').'“ '.$channel.'.'
            : $plural.' '.$years.' wurden an '.$entries->count().' Mitglieder '.$channel.'.';

        return ActivityLogger::log(
            $action,
            $description,
            $entries->count() === 1 ? 'MembershipFeeEntry' : ($yearIds->count() === 1 ? 'MembershipFeeYear' : null),
            $entries->count() === 1 ? $entries->first()->entryID : ($yearIds->count() === 1 ? $yearIds->first() : null),
            $entries->count() > 1
                ? ActivityLogger::created(['members' => $this->memberNames($entries)], ['members' => 'Mitglieder'])
                : null,
            $continues,
        )->activityLogID;
    }

    /**
     * @param  Collection<int, MembershipFeeEntry>  $entries
     * @return list<string>
     */
    private function memberNames(Collection $entries): array
    {
        return $entries
            ->map(fn ($entry) => $entry->member?->full_name)
            ->filter()
            ->values()
            ->all();
    }

    private function formatAmount(mixed $amount): ?string
    {
        return $amount === null
            ? null
            : number_format((float) $amount, 2, ',', '.').' €';
    }

    public function render(MembershipFeeYearStatus $yearStatus)
    {
        $years = MembershipFeeYear::query()
            ->orderByDesc('year')
            ->get();

        $selectedYear = $this->selectedYear();

        $entries = $this->tab === 'beitraege' ? $this->filteredEntries() : collect();

        $allEntries = $selectedYear ? $yearStatus->entries($selectedYear) : collect();

        $totals = collect(['open', 'paid', 'exempt'])
            ->mapWithKeys(fn (string $status) => [$status => [
                'count' => $allEntries->where('status', $status)->count(),
                'amount' => $allEntries->where('status', $status)
                    ->sum(fn ($entry) => (float) ($entry->amount ?? $selectedYear?->default_amount)),
            ]])
            ->all();

        $sepaEnabled = $selectedYear
            && auth()->user()?->hasAnyRole(['admin', 'kassier'])
            && app(PlanEntitlements::class)->allows(Feature::SepaDirectDebit);

        return view('livewire.membership-fees.index', [
            'years' => $years,
            'selectedYear' => $selectedYear,
            'entries' => $entries,
            'referenceYear' => $this->tab === 'beitraege' && $entries->isEmpty() ? $this->otherYearOfSearchedReference() : null,
            'totals' => $totals,
            'yearStatus' => $selectedYear ? $yearStatus->status($selectedYear, $allEntries) : [],
            'pendingPrescriptions' => $this->tab === 'versand' ? $yearStatus->pendingPrescriptions($allEntries) : null,
            'dueReminders' => $this->tab === 'versand' ? $yearStatus->dueReminders($allEntries) : null,
            'sepaCandidates' => $sepaEnabled && $this->tab === 'versand'
                ? app(SepaDebitRuns::class)->candidates($selectedYear)->count()
                : null,
            'sepaEnabled' => $sepaEnabled,
        ])->layout('layouts.app', [
            'title' => 'Mitgliedsbeiträge | VEMA',
            'heading' => 'Mitgliedsbeiträge',
        ]);
    }
}
