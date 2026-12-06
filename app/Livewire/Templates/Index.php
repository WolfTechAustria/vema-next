<?php

namespace App\Livewire\Templates;

use App\Models\Template;
use App\Services\ActivityLogger;
use App\Services\MemberFields;
use App\Services\WelcomeMailService;
use Livewire\Component;

class Index extends Component
{
    public ?int $selectedTemplateID = null;

    public $templates;

    public string $name = '';

    public string $subject = '';

    public string $bodyHtml = '';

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
        ]);

        $template = Template::findOrFail(
            $this->selectedTemplateID
        );

        $before = $template->only(array_keys(self::ACTIVITY_LABELS));

        $template->update([
            'name' => $validated['name'],
            'subject' => $validated['subject'],
            'body_html' => $validated['bodyHtml'],
            'active' => true,
        ]);

        $changes = ActivityLogger::changes(
            $before,
            $template->fresh()->only(array_keys(self::ACTIVITY_LABELS)),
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
        'body_html' => 'Text',
    ];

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
