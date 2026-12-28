<?php

namespace App\Livewire\Circulars;

use App\Enums\CircularStatus;
use App\Models\Circular;
use App\Models\CircularAttachment;
use App\Models\CircularRecipient;
use App\Models\ExternalContact;
use App\Models\Member;
use App\Models\MemberField;
use App\Models\RecipientGroup;
use App\Models\Template;
use App\Services\ActivityLogger;
use App\Services\MemberFields;
use App\Services\TemplateRendererService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Index extends Component
{
    use WithFileUploads;

    public array $existingAttachments = [];

    public string $recipientSearch = '';

    #[Locked]
    public ?int $editingCircularID = null;

    /**
     * Versandstand beim Öffnen; hat er sich bis zum Speichern geändert, wird
     * nicht gespeichert.
     */
    #[Locked]
    public ?CircularStatus $editingStatus = null;

    /**
     * Bereits beschickte Empfänger des bearbeiteten Rundschreibens (bleiben fix).
     *
     * @var list<string>
     */
    #[Locked]
    public array $sentMemberIDs = [];

    /**
     * @var list<string>
     */
    #[Locked]
    public array $sentExternalIDs = [];

    /**
     * Rundschreiben, dessen Anhänge beim Anlegen der Kopie übernommen werden.
     */
    #[Locked]
    public ?int $copiedCircularID = null;

    public bool $showPreview = false;

    /**
     * Angezeigtes gespeichertes Rundschreiben; null = Inhalt des offenen Dialogs.
     */
    #[Locked]
    public ?int $previewCircularID = null;

    public string $previewRecipient = '';

    public string $previewMode = 'email';

    public string $recipientEmailFilter = 'all';

    public array $selectedRecipients = [];

    public array $selectedExternalRecipients = [];

    public array $attachments = [];

    public bool $showCreateDialog = false;

    public string $title = '';

    public ?int $templateID = null;

    public string $subject = '';

    public string $bodyHtml = '';

    public function createCircular(): void
    {
        $validated = $this->validate([
            'title' => [
                'required',
                'string',
                'max:200',
            ],

            'templateID' => [
                'nullable',
                'exists:tb_templates,templateID',
            ],

            'subject' => [
                'nullable',
                'string',
                'max:255',
            ],

            'bodyHtml' => [
                'nullable',
                'string',
            ],

            'attachments.*' => [
                'file',
                'max:10240',
                'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png',
            ],
        ]);

        $before = null;
        $status = CircularStatus::Draft;

        if ($this->editingCircularID) {

            $circular = Circular::findOrFail(
                $this->editingCircularID
            );

            $before = $this->circularSnapshot($circular);
            $status = $circular->deliveryStatus();

            if ($status !== $this->editingStatus) {
                $this->addError('editing', 'Das Rundschreiben wurde inzwischen versendet. Bitte schließe den Dialog und öffne es neu.');

                return;
            }

            if ($status !== CircularStatus::PartiallySent) {
                $circular->update([
                    'title' => $validated['title'],
                    'templateID' => $validated['templateID'] ?? null,
                    'subject' => $validated['subject'] ?? null,
                    'body_html' => $validated['bodyHtml'] ?? '',
                ]);
            }

        } else {

            $circular = Circular::create([
                'title' => $validated['title'],
                'templateID' => $validated['templateID'] ?? null,
                'subject' => $validated['subject'] ?? null,
                'body_html' => $validated['bodyHtml'] ?? '',
                'status' => 'draft',
            ]);
        }

        $this->syncRecipients($circular);

        if ($status !== CircularStatus::Draft) {
            $circular->markSentWhenComplete();
        }

        /*
         * Anhänge speichern
         */
        foreach ($status === CircularStatus::PartiallySent ? [] : $this->attachments as $file) {

            $originalName = $file->getClientOriginalName();

            $path = $file->store(
                'circulars/'.$circular->circularID,
                'local'
            );

            CircularAttachment::create([
                'circularID' => $circular->circularID,
                'file_name' => $originalName,
                'file_path' => $path,
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
            ]);
        }

        if ($before === null) {
            $this->copyAttachmentsTo($circular);
        }

        $after = $this->circularSnapshot($circular->fresh());

        if ($before === null) {
            ActivityLogger::log(
                'circular.created',
                'Rundschreiben „'.$circular->title.'“ wurde als Entwurf angelegt.',
                'Circular',
                $circular->circularID,
                ActivityLogger::created($after, self::ACTIVITY_LABELS, self::ACTIVITY_MASKED)
            );
        } else {
            $changes = ActivityLogger::changes($before, $after, self::ACTIVITY_LABELS, self::ACTIVITY_MASKED);

            if ($changes !== []) {
                ActivityLogger::log(
                    'circular.updated',
                    'Rundschreiben „'.$circular->title.'“ wurde '.($status === CircularStatus::Sent ? 'nach dem Versand ' : '').'geändert.',
                    'Circular',
                    $circular->circularID,
                    $changes
                );
            }
        }

        $wasEditing = $before !== null;

        $this->closeDialog();

        session()->flash(
            'success',
            $wasEditing
                ? 'Änderungen wurden gespeichert.'
                : 'Rundschreiben wurde als Entwurf angelegt.'
        );
    }

    /**
     * Offene Empfänger an die Auswahl angleichen. Bereits beschickte bleiben
     * samt Versanddatum unverändert, auch wenn sie nicht mehr ausgewählt sind.
     */
    private function syncRecipients(Circular $circular): void
    {
        $existing = $circular->recipients()->get();
        $memberRows = $existing->whereNotNull('memberID')->keyBy('memberID');
        $externalRows = $existing->whereNotNull('externalContactID')->keyBy('externalContactID');

        $keep = $existing->whereNotNull('sent_at')->modelKeys();

        foreach (array_unique(array_map(intval(...), $this->selectedRecipients)) as $memberID) {
            $row = $memberRows->get($memberID);

            if ($row?->sent_at) {
                continue;
            }

            $member = Member::query()
                ->with('emails')
                ->findOrFail($memberID);

            $email = $member->emails
                ->first()?->email;

            $row ??= new CircularRecipient([
                'circularID' => $circular->circularID,
                'memberID' => $memberID,
                'externalContactID' => null,
            ]);

            $row->fill([
                'delivery_method' => $email ? 'email' : 'post',
                'email' => $email,
            ])->save();

            $keep[] = $row->recipientID;
        }

        foreach (array_unique(array_map(intval(...), $this->selectedExternalRecipients)) as $externalContactID) {
            $row = $externalRows->get($externalContactID);

            if ($row?->sent_at) {
                continue;
            }

            $contact = ExternalContact::query()
                ->where('active', true)
                ->findOrFail($externalContactID);

            $row ??= new CircularRecipient([
                'circularID' => $circular->circularID,
                'memberID' => null,
                'externalContactID' => $externalContactID,
            ]);

            $row->fill([
                'delivery_method' => 'email',
                'email' => $contact->email,
            ])->save();

            $keep[] = $row->recipientID;
        }

        $circular->recipients()
            ->whereNull('sent_at')
            ->whereNotIn('recipientID', $keep)
            ->delete();
    }

    /**
     * Anhänge des kopierten Rundschreibens als eigene Dateien übernehmen,
     * soweit sie im Dialog nicht entfernt wurden.
     */
    private function copyAttachmentsTo(Circular $circular): void
    {
        if (! $this->copiedCircularID) {
            return;
        }

        $attachments = CircularAttachment::query()
            ->where('circularID', $this->copiedCircularID)
            ->whereIn('attachmentID', array_column($this->existingAttachments, 'attachmentID'))
            ->get();

        foreach ($attachments as $attachment) {
            if (! $attachment->file_path || ! Storage::disk('local')->exists($attachment->file_path)) {
                continue;
            }

            $path = 'circulars/'.$circular->circularID.'/'.Str::random(40).'.'.pathinfo($attachment->file_path, PATHINFO_EXTENSION);

            Storage::disk('local')->copy($attachment->file_path, $path);

            CircularAttachment::create([
                'circularID' => $circular->circularID,
                'file_name' => $attachment->file_name,
                'file_path' => $path,
                'mime_type' => $attachment->mime_type,
                'file_size' => $attachment->file_size,
            ]);
        }
    }

    public function openCreateDialog(): void
    {
        $this->closeDialog();

        $this->showCreateDialog = true;
    }

    public function closeDialog(): void
    {
        $this->reset([
            'showCreateDialog',
            'title',
            'templateID',
            'subject',
            'bodyHtml',
            'attachments',
            'selectedRecipients',
            'selectedExternalRecipients',
            'editingCircularID',
            'editingStatus',
            'sentMemberIDs',
            'sentExternalIDs',
            'copiedCircularID',
            'existingAttachments',
        ]);

        $this->resetValidation();
    }

    /**
     * Neuer Entwurf mit Text und Anhängen eines vorhandenen Rundschreibens.
     * Empfänger werden bewusst nicht übernommen; gespeichert wird erst im Dialog.
     */
    public function copyCircular(int $circularID): void
    {
        $circular = Circular::query()
            ->with('attachments')
            ->findOrFail($circularID);

        $this->closeDialog();
        $this->closePreview();

        $this->copiedCircularID = $circular->circularID;
        $this->existingAttachments = $this->attachmentList($circular);
        $this->title = Str::limit($circular->title, 190, '').' (Kopie)';
        $this->templateID = $circular->templateID;
        $this->subject = $circular->subject ?? '';
        $this->bodyHtml = $circular->body_html ?? '';

        $this->showCreateDialog = true;
    }

    public function updatedTemplateID(): void
    {
        if (! $this->templateID) {
            $this->subject = '';
            $this->bodyHtml = '';

            return;
        }

        $template = Template::findOrFail(
            $this->templateID
        );

        $this->subject = $template->subject ?? '';
        $this->bodyHtml = $template->body_html ?? '';
    }

    public function removeAttachment(int $index): void
    {
        if (! isset($this->attachments[$index])) {
            return;
        }

        unset($this->attachments[$index]);

        $this->attachments = array_values(
            $this->attachments
        );
    }

    public function selectAllFilteredRecipients(): void
    {
        $members = Member::query()
            ->with('emails')
            ->where('active', 1)
            ->when(
                $this->recipientSearch,
                function ($query) {
                    $query->where(function ($query) {
                        $query
                            ->where('name', 'like', '%'.$this->recipientSearch.'%')
                            ->orWhere('surname', 'like', '%'.$this->recipientSearch.'%');
                    });
                }
            )
            ->when(
                $this->recipientEmailFilter === 'with_email',
                fn ($query) => $query->whereHas('emails')
            )
            ->when(
                $this->recipientEmailFilter === 'without_email',
                fn ($query) => $query->whereDoesntHave('emails')
            )
            ->orderBy('surname')
            ->orderBy('name')
            ->get();

        $this->selectedRecipients = $members
            ->pluck('memberID')
            ->map(fn ($id) => (string) $id)
            ->merge($this->sentMemberIDs)
            ->unique()
            ->values()
            ->all();
    }

    public function clearRecipientSelection(): void
    {
        $this->selectedRecipients = $this->sentMemberIDs;
        $this->selectedExternalRecipients = $this->sentExternalIDs;
    }

    public function addRecipientGroup(int $groupID): void
    {
        $group = RecipientGroup::query()
            ->with([
                'members',
                'externalContacts',
            ])
            ->findOrFail($groupID);

        /*
         * Mitglieder übernehmen
         */
        $memberIds = $group->members
            ->pluck('memberID')
            ->map(fn ($id) => (string) $id)
            ->all();

        $this->selectedRecipients = array_values(
            array_unique([
                ...$this->selectedRecipients,
                ...$memberIds,
            ])
        );

        /*
         * Externe Kontakte übernehmen
         */
        $externalContactIds = $group->externalContacts
            ->pluck('externalContactID')
            ->map(fn ($id) => (string) $id)
            ->all();

        $this->selectedExternalRecipients = array_values(
            array_unique([
                ...$this->selectedExternalRecipients,
                ...$externalContactIds,
            ])
        );
    }

    /**
     * Ein vollständig versendetes Rundschreiben öffnet sich nur nach
     * ausdrücklicher Bestätigung zum Bearbeiten, sonst in der Ansicht.
     */
    public function editCircular(int $circularID, bool $confirmed = false): void
    {
        $circular = Circular::query()
            ->with([
                'recipients',
                'attachments',
            ])
            ->findOrFail($circularID);

        $status = $circular->deliveryStatus();

        if ($status === CircularStatus::Sent && ! $confirmed) {
            $this->openPreview($circularID);

            return;
        }

        $this->closeDialog();
        $this->closePreview();

        $this->existingAttachments = $this->attachmentList($circular);

        $this->editingCircularID = $circular->circularID;
        $this->editingStatus = $status;

        $sentRecipients = $circular->recipients->whereNotNull('sent_at');
        $this->sentMemberIDs = $this->recipientIDs($sentRecipients, 'memberID');
        $this->sentExternalIDs = $this->recipientIDs($sentRecipients, 'externalContactID');

        $this->title = $circular->title;
        $this->templateID = $circular->templateID;
        $this->subject = $circular->subject ?? '';
        $this->bodyHtml = $circular->body_html ?? '';

        /*
         * Mitglieder laden
         */
        $this->selectedRecipients = $this->recipientIDs($circular->recipients, 'memberID');

        /*
         * Externe Kontakte laden
         */
        $this->selectedExternalRecipients = $this->recipientIDs($circular->recipients, 'externalContactID');

        $this->showCreateDialog = true;
    }

    public function removeExistingAttachment(int $attachmentID): void
    {
        // Kopie: der Anhang gehört noch zum ursprünglichen Rundschreiben.
        if (! $this->editingCircularID) {
            $this->forgetExistingAttachment($attachmentID);

            return;
        }

        $circular = Circular::findOrFail($this->editingCircularID);

        if ($this->contentLocked() || $circular->deliveryStatus() !== $this->editingStatus) {
            $this->addError('editing', 'Anhänge lassen sich nicht mehr ändern, weil das Rundschreiben bereits teilweise versendet ist.');

            return;
        }

        $attachment = $circular->attachments()->findOrFail($attachmentID);
        $before = $this->circularSnapshot($circular);

        if ($attachment->file_path && Storage::disk('local')->exists($attachment->file_path)) {
            Storage::disk('local')->delete($attachment->file_path);
        }

        $attachment->delete();

        ActivityLogger::log(
            'circular.updated',
            'Anhang „'.$attachment->file_name.'“ wurde aus dem Rundschreiben „'.$circular->title.'“ entfernt.',
            'Circular',
            $circular->circularID,
            ActivityLogger::changes($before, $this->circularSnapshot($circular->fresh()), self::ACTIVITY_LABELS, self::ACTIVITY_MASKED)
        );

        $this->forgetExistingAttachment($attachmentID);
    }

    private function forgetExistingAttachment(int $attachmentID): void
    {
        $this->existingAttachments = array_values(
            array_filter(
                $this->existingAttachments,
                fn ($item) => (int) $item['attachmentID'] !== $attachmentID
            )
        );
    }

    /**
     * Teilversendet: Text, Betreff und Anhänge sind gesperrt, damit alle
     * Empfänger dasselbe Schreiben bekommen.
     */
    public function contentLocked(): bool
    {
        return $this->editingStatus === CircularStatus::PartiallySent;
    }

    /**
     * Vorschau eines gespeicherten Rundschreibens oder, ohne ID, des noch
     * ungespeicherten Inhalts im Dialog.
     */
    public function openPreview(?int $circularID = null): void
    {
        $this->previewCircularID = $circularID;
        $this->previewRecipient = '';
        $this->showPreview = true;

        $first = $this->previewRecipients()->first();

        if ($first) {
            $this->selectPreviewRecipient($this->previewKey($first));
        }
    }

    public function closePreview(): void
    {
        $this->reset(['showPreview', 'previewCircularID', 'previewRecipient', 'previewMode']);
    }

    public function selectPreviewRecipient(string $key): void
    {
        $recipient = $this->previewRecipients()->first(fn (CircularRecipient $recipient) => $this->previewKey($recipient) === $key);

        if (! $recipient) {
            return;
        }

        $this->previewRecipient = $key;
        $this->previewMode = $recipient->delivery_method === 'post' ? 'post' : 'email';
    }

    /**
     * Platzhalter zum Einfügen in den Text, inklusive eigener Mitgliederfelder.
     *
     * @return array<string, string>
     */
    public function placeholders(): array
    {
        return [
            '{{salutation}} {{first_name}}' => 'Anrede + Vorname',
            ...TemplateRendererService::CIRCULAR_PLACEHOLDERS,
            ...app(MemberFields::class)->fields()
                ->mapWithKeys(fn (MemberField $field) => [$field->placeholder() => $field->name])
                ->all(),
        ];
    }

    private function previewCircular(): Circular
    {
        if ($this->previewCircularID) {
            return Circular::query()->with('attachments')->findOrFail($this->previewCircularID);
        }

        return new Circular([
            'title' => $this->title,
            'subject' => $this->subject,
            'body_html' => $this->bodyHtml,
        ]);
    }

    /**
     * Empfänger der Vorschau. Ohne Auswahl dient das erste aktive Mitglied als Beispiel.
     *
     * @return Collection<int, CircularRecipient>
     */
    private function previewRecipients(): Collection
    {
        if ($this->previewCircularID) {
            return CircularRecipient::query()
                ->where('circularID', $this->previewCircularID)
                ->with(['member.city', 'externalContact'])
                ->get()
                ->filter(fn (CircularRecipient $recipient) => $recipient->addressee() !== null)
                ->sortBy('display_name', SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
                ->toBase();
        }

        $members = Member::query()->with(['emails', 'city'])->whereIn('memberID', $this->selectedRecipients)->get();
        $contacts = ExternalContact::query()->whereIn('externalContactID', $this->selectedExternalRecipients)->get();

        if ($members->isEmpty() && $contacts->isEmpty()) {
            $members = Member::query()->with(['emails', 'city'])->where('active', 1)->orderBy('surname')->orderBy('name')->limit(1)->get();
        }

        return $members->toBase()
            ->map(function (Member $member) {
                $email = $member->emails->first()?->email;

                return (new CircularRecipient([
                    'memberID' => $member->memberID,
                    'delivery_method' => $email ? 'email' : 'post',
                    'email' => $email,
                ]))->setRelation('member', $member)->setRelation('externalContact', null);
            })
            ->merge($contacts->toBase()->map(fn (ExternalContact $contact) => (new CircularRecipient([
                'externalContactID' => $contact->externalContactID,
                'delivery_method' => 'email',
                'email' => $contact->email,
            ]))->setRelation('member', null)->setRelation('externalContact', $contact)))
            ->sortBy('display_name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    private function previewKey(CircularRecipient $recipient): string
    {
        return $recipient->memberID ? 'm'.$recipient->memberID : 'c'.$recipient->externalContactID;
    }

    /**
     * Daten für den Vorschau-Dialog. Der Brief wird als PDF über eine eigene
     * Route geladen; dafür liegt sein Inhalt so lange in der Sitzung.
     *
     * @return array<string, mixed>|null
     */
    private function previewData(): ?array
    {
        if (! $this->showPreview) {
            return null;
        }

        $circular = $this->previewCircular();
        $recipients = $this->previewRecipients();
        $selected = $recipients->first(fn (CircularRecipient $recipient) => $this->previewKey($recipient) === $this->previewRecipient);

        $canEmail = $selected?->delivery_method === 'email' && filled($selected->email);
        $mode = $canEmail && ($this->previewMode === 'email' || ! $selected->member) ? 'email' : 'post';

        $household = $canEmail
            ? $recipients->filter(fn (CircularRecipient $recipient) => $recipient->delivery_method === 'email'
                && CircularRecipient::normalizeEmail($recipient->email) === CircularRecipient::normalizeEmail($selected->email))->values()
            : new Collection;

        $emailHtml = null;
        $letterUrl = null;

        if ($selected && $mode === 'email') {
            $emailHtml = view('emails.circular', [
                'circular' => $circular,
                'body' => app(TemplateRendererService::class)->circularForRecipients(
                    $circular->body_html ?? '',
                    $household->map(fn (CircularRecipient $recipient) => $recipient->addressee())->filter(),
                ),
            ])->render();
        } elseif ($selected?->member) {
            $letter = [
                'title' => $circular->title,
                'subject' => $circular->subject,
                'body_html' => $circular->body_html,
            ];

            session()->put('circular_preview', $letter);

            $letterUrl = route('circulars.letter-preview', [
                'member' => $selected->member,
                'v' => md5(serialize($letter)),
            ]);
        }

        return [
            'circular' => $circular,
            'status' => $this->previewCircularID ? $circular->deliveryStatus() : null,
            'recipients' => $recipients->mapWithKeys(fn (CircularRecipient $recipient) => [$this->previewKey($recipient) => $recipient]),
            'isExample' => ! $this->previewCircularID && $this->selectedRecipients === [] && $this->selectedExternalRecipients === [],
            'selected' => $selected,
            'mode' => $mode,
            'canEmail' => $canEmail,
            'household' => $household,
            'emailHtml' => $emailHtml,
            'letterUrl' => $letterUrl,
            'unknownPlaceholders' => $this->unknownPlaceholders($circular),
        ];
    }

    /**
     * Platzhalter, die im Rundschreiben unverändert stehen bleiben würden,
     * z. B. {{amount}} aus einer Beitragsvorlage. Im Betreff wird keiner ersetzt.
     *
     * @return list<string>
     */
    private function unknownPlaceholders(Circular $circular): array
    {
        preg_match_all('/\{\{[^{}]*\}\}/u', $circular->body_html ?? '', $body);
        preg_match_all('/\{\{[^{}]*\}\}/u', $circular->subject ?? '', $subject);

        return array_values(array_unique([
            ...array_diff($body[0], array_keys($this->placeholders())),
            ...$subject[0],
        ]));
    }

    /**
     * @return list<array{attachmentID: int, file_name: string, file_size: ?int}>
     */
    private function attachmentList(Circular $circular): array
    {
        return array_values($circular->attachments
            ->map(fn (CircularAttachment $attachment) => [
                'attachmentID' => $attachment->attachmentID,
                'file_name' => $attachment->file_name,
                'file_size' => $attachment->file_size,
            ])
            ->all());
    }

    /**
     * @param  EloquentCollection<int, CircularRecipient>  $recipients
     * @return list<string>
     */
    private function recipientIDs(EloquentCollection $recipients, string $column): array
    {
        return array_values($recipients
            ->whereNotNull($column)
            ->pluck($column)
            ->map(fn ($id) => (string) $id)
            ->all());
    }

    /**
     * @var array<string, string>
     */
    private const ACTIVITY_LABELS = [
        'title' => 'Titel',
        'template' => 'Template',
        'subject' => 'Betreff',
        'body_html' => 'Text',
        'recipients' => 'Empfänger',
        'attachments' => 'Anhänge',
    ];

    /**
     * Lange Texte erscheinen im Protokoll nur als „geändert“.
     *
     * @var list<string>
     */
    private const ACTIVITY_MASKED = ['body_html'];

    /**
     * Empfänger als Anzahl plus sortierte Namensliste, damit auch der
     * Austausch einzelner Empfänger erkannt wird.
     *
     * @return array{title: string, template: ?string, subject: ?string, body_html: ?string, recipients: ?string, attachments: list<string>}
     */
    private function circularSnapshot(Circular $circular): array
    {
        $circular->load([
            'template',
            'recipients.member',
            'recipients.externalContact',
            'attachments',
        ]);

        $recipientNames = $circular->recipients
            ->map(fn ($recipient) => $recipient->display_name)
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return [
            'title' => $circular->title,
            'template' => $circular->template?->name,
            'subject' => $circular->subject,
            'body_html' => $circular->body_html,
            'recipients' => $recipientNames->isEmpty()
                ? null
                : $recipientNames->count().' ('.$recipientNames->implode(', ').')',
            'attachments' => $circular->attachments->pluck('file_name')->all(),
        ];
    }

    public function render()
    {
        $templates = Template::query()
            ->letters()
            ->where('active', true)
            ->orderBy('name')
            ->get();

        $circulars = Circular::query()
            ->with('recipients')
            ->withCount('recipients')
            ->withCount([
                'recipients as post_recipients_count' => fn ($query) => $query->where('delivery_method', 'post'),

                'recipients as open_post_recipients_count' => fn ($query) => $query
                    ->where('delivery_method', 'post')
                    ->whereNull('sent_at'),

                'recipients as open_email_recipients_count' => fn ($query) => $query
                    ->where('delivery_method', 'email')
                    ->whereNotNull('email')
                    ->whereNull('sent_at'),
            ])
            ->latest('created_at')
            ->get();

        $recipientGroups = RecipientGroup::query()
            ->withCount('members')
            ->orderBy('name')
            ->get();

        $members = Member::query()
            ->with('emails')
            ->where('active', 1)
            ->when(
                $this->recipientSearch,
                function ($query) {
                    $query->where(function ($query) {
                        $query
                            ->where('name', 'like', '%'.$this->recipientSearch.'%')
                            ->orWhere('surname', 'like', '%'.$this->recipientSearch.'%');
                    });
                }
            )
            ->when(
                $this->recipientEmailFilter === 'with_email',
                fn ($query) => $query->whereHas('emails')
            )
            ->when(
                $this->recipientEmailFilter === 'without_email',
                fn ($query) => $query->whereDoesntHave('emails')
            )
            ->orderBy('surname')
            ->orderBy('name')
            ->get();

        $externalContacts = ExternalContact::query()
            ->where('active', true)
            ->orderBy('surname')
            ->orderBy('name')
            ->get();

        return view(
            'livewire.circulars.index',
            [
                'circulars' => $circulars,
                'templates' => $templates,
                'members' => $members,
                'recipientGroups' => $recipientGroups,
                'externalContacts' => $externalContacts,
                'preview' => $this->previewData(),
            ]
        )->layout('layouts.app', [
            'title' => 'Rundschreiben | VEMA',
            'heading' => 'Rundschreiben',
        ]);

    }
}
