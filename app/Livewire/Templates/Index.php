<?php

namespace App\Livewire\Templates;

use App\Models\Template;
use App\Services\ActivityLogger;
use App\Services\MemberFields;
use App\Services\WelcomeMailService;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Index extends Component
{
    public ?int $selectedTemplateID = null;

    public $templates;

    public string $name = '';

    public string $subject = '';

    public string $bodyHtml = '';

    /**
     * @var array{show: bool, size: int|string, bold: bool, italic: bool, underline: bool, color: string, align: string}
     */
    public array $subjectStyle = Template::DEFAULT_SUBJECT_STYLE;

    public string $dateAlign = Template::DEFAULT_DATE_ALIGN;

    // In der Livewire-Komponente
    public array $placeholders = [
        '{{first_name}}' => 'Vorname',
        '{{last_name}}' => 'Nachname',
        '{{full_name}}' => 'Vollständiger Name',
        '{{street}}' => 'Straße',
        '{{zip}}' => 'PLZ',
        '{{city}}' => 'Ort',
        '{{year}}' => 'Jahr',
        '{{amount}}' => 'Betrag',
        '{{due_date}}' => 'Fälligkeit',
        '{{salutation}}' => 'Anrede',
        '{{reminder_level}}' => 'Erinnerungsstufe',
        '{{payment_reference}}' => 'Zahlungsreferenz',
    ];

    public function mount(): void
    {
        $this->templates = Template::query()
            ->where('active', true)
            ->orderBy('name')
            ->get();

        $template = $this->templates->first();

        if ($template) {
            $this->selectedTemplateID = $template->templateID;

            $this->loadTemplate();
        }
    }

    public function updatedSelectedTemplateID(): void
    {
        $this->loadTemplate();
    }

    protected function loadTemplate(): void
    {
        if (! $this->selectedTemplateID) {
            return;
        }

        $template = Template::findOrFail(
            $this->selectedTemplateID
        );

        $this->name = $template->name;
        $this->subject = $template->subject ?? '';
        $this->bodyHtml = $template->body_html ?? '';
        $this->subjectStyle = $template->subjectStyle();
        $this->dateAlign = $template->dateAlign();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => [
                'required',
                'string',
                'max:150',
            ],
            'subject' => [
                'nullable',
                'string',
                'max:255',
            ],
            'bodyHtml' => [
                'required',
                'string',
            ],
            'subjectStyle.show' => ['required', 'boolean'],
            'subjectStyle.size' => ['required', 'integer', Rule::in(Template::SUBJECT_SIZES)],
            'subjectStyle.bold' => ['required', 'boolean'],
            'subjectStyle.italic' => ['required', 'boolean'],
            'subjectStyle.underline' => ['required', 'boolean'],
            'subjectStyle.color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/D'],
            'subjectStyle.align' => ['required', Rule::in(array_keys(Template::ALIGNMENTS))],
            'dateAlign' => ['required', Rule::in(array_keys(Template::ALIGNMENTS))],
        ], [
            'dateAlign.*' => 'Bitte eine Ausrichtung wählen.',
            'subjectStyle.size.*' => 'Bitte eine Schriftgröße aus der Liste wählen.',
            'subjectStyle.color.*' => 'Bitte eine gültige Farbe wählen.',
            'subjectStyle.align.*' => 'Bitte eine Ausrichtung wählen.',
        ]);

        $template = Template::findOrFail(
            $this->selectedTemplateID
        );

        $before = $this->activitySnapshot($template);

        $template->update([
            'name' => $validated['name'],
            'subject' => $validated['subject'],
            'body_html' => $validated['bodyHtml'],
            'active' => true,
            ...($template->isFeeLetter() ? ['date_align' => $validated['dateAlign'], 'subject_style' => [
                'show' => (bool) $validated['subjectStyle']['show'],
                'size' => (int) $validated['subjectStyle']['size'],
                'bold' => (bool) $validated['subjectStyle']['bold'],
                'italic' => (bool) $validated['subjectStyle']['italic'],
                'underline' => (bool) $validated['subjectStyle']['underline'],
                'color' => strtolower($validated['subjectStyle']['color']),
                'align' => $validated['subjectStyle']['align'],
            ]] : []),
        ]);

        $changes = ActivityLogger::changes(
            $before,
            $this->activitySnapshot($template->fresh()),
            self::ACTIVITY_LABELS,
            masked: ['body_html']
        );

        if ($changes !== []) {
            ActivityLogger::log(
                'template.updated',
                'Template „'.$template->name.'“ wurde geändert.',
                'Template',
                $template->templateID,
                $changes
            );
        }

        $this->selectedTemplateID =
            $template->templateID;

        session()->flash(
            'success',
            'Template wurde gespeichert.'
        );
    }

    /**
     * @var array<string, string>
     */
    private const ACTIVITY_LABELS = [
        'name' => 'Bezeichnung',
        'subject' => 'Betreff',
        'subject_style' => 'Darstellung des Betreffs',
        'date_align' => 'Position von Ort und Datum',
        'body_html' => 'Text',
    ];

    /**
     * @return array<string, mixed>
     */
    private function activitySnapshot(Template $template): array
    {
        return [
            ...$template->only(['name', 'subject', 'body_html']),
            'subject_style' => $template->subjectStyleSummary(),
            'date_align' => Template::ALIGNMENTS[$template->dateAlign()],
        ];
    }

    /**
     * Platzhalter der gewählten Vorlage — Willkommens-E-Mails kennen z. B.
     * keine Beitragsdaten.
     *
     * @return list<string>
     */
    public function availablePlaceholders(): array
    {
        $key = $this->selectedTemplate()?->key;

        // Eigene Mitgliederfelder überall dort, wo es um ein Mitglied geht.
        $customFields = $key === Template::STAFF_WELCOME
            ? []
            : array_keys(app(MemberFields::class)->placeholders(null));

        return [...array_keys(WelcomeMailService::PLACEHOLDERS[$key] ?? $this->placeholders), ...$customFields];
    }

    public function selectedTemplate(): ?Template
    {
        return $this->templates?->firstWhere('templateID', $this->selectedTemplateID);
    }

    public function render()
    {
        return view('livewire.templates.index')
            ->layout('layouts.app', [
                'title' => 'Templates | VEMA',
                'heading' => 'Templates',
            ]);
    }
}
