<?php

namespace App\Livewire\Events;

use App\Models\ClubEvent;
use App\Models\ClubEventCategory;
use App\Services\ActivityLogger;
use App\Services\EventCategorizer;
use App\Services\EventCategorySuggester;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Terminkategorien verwalten und aus den Titeln der Termine vorschlagen
 * lassen (Abschnitt auf der Seite Termine).
 */
class Categories extends Component
{
    private const MAX_KEYWORDS = 20;

    /**
     * @var list<array{name: string, keywords: list<string>, count: int, examples: list<string>}>
     */
    public array $suggestions = [];

    /**
     * Angehakte Vorschläge (Position in $suggestions).
     *
     * @var list<string>
     */
    public array $selected = [];

    /**
     * Es wurde gesucht, aber nichts gefunden.
     */
    public bool $nothingFound = false;

    public bool $showForm = false;

    public ?int $editingCategoryID = null;

    public string $name = '';

    /**
     * Ein Suchbegriff je Zeile.
     */
    public string $keywords = '';

    /**
     * Nach dem Speichern eines Termins oder Abgleichen eines Kalenders neu zählen.
     */
    #[On('events-changed')]
    public function refreshCounts(): void {}

    #[On('suggest-event-categories')]
    public function suggest(EventCategorySuggester $suggester): void
    {
        $this->resetValidation();
        $this->suggestions = $suggester->suggest(
            $this->recentEvents(),
            ClubEventCategory::allKeywords()
        );
        $this->selected = array_map(strval(...), array_keys($this->suggestions));
        $this->nothingFound = $this->suggestions === [];
    }

    public function discardSuggestions(): void
    {
        $this->reset(['suggestions', 'selected', 'nothingFound']);
        $this->resetValidation();
    }

    /**
     * Angehakte Vorschläge zu einer Kategorie zusammenfassen.
     */
    public function mergeSelected(EventCategorizer $categorizer): void
    {
        $chosen = $this->chosenSuggestions();

        if (count($chosen) < 2) {
            $this->addError('selected', 'Zum Zusammenfassen bitte mindestens zwei Vorschläge anhaken.');

            return;
        }

        $keywords = array_values(array_unique(array_merge(...array_column($chosen, 'keywords'))));
        $titles = $this->recentEvents()
            ->filter(fn (ClubEvent $event) => $categorizer->categoriesFor($event, [$keywords]) !== [])
            ->pluck('title');

        $merged = [
            'name' => reset($chosen)['name'],
            'keywords' => $keywords,
            'count' => $titles->count(),
            'examples' => array_values($titles->unique()->take(3)->all()),
        ];

        $this->suggestions = [$merged, ...array_values(array_diff_key($this->suggestions, $chosen))];
        $this->selected = ['0'];
        $this->resetValidation();
    }

    public function acceptSuggestions(EventCategorizer $categorizer): void
    {
        $chosen = $this->chosenSuggestions();

        if ($chosen === []) {
            $this->addError('selected', 'Bitte mindestens einen Vorschlag anhaken.');

            return;
        }

        $this->suggestions = array_values($chosen);
        $this->selected = array_map(strval(...), array_keys($this->suggestions));

        $validated = $this->validate([
            'suggestions.*.name' => ['required', 'string', 'max:100', 'distinct:ignore_case', Rule::unique('tb_event_categories', 'name')],
            'suggestions.*.keywords' => ['required', 'array', 'max:'.self::MAX_KEYWORDS],
            'suggestions.*.keywords.*' => ['required', 'string', 'max:150'],
        ], [
            'suggestions.*.name.distinct' => 'Dieser Name kommt doppelt vor.',
            'suggestions.*.name.unique' => 'Diese Kategorie gibt es schon.',
        ], [
            'suggestions.*.name' => 'Name',
            'suggestions.*.keywords' => 'Suchbegriffe',
        ]);

        DB::transaction(function () use ($validated, $categorizer) {
            foreach ($validated['suggestions'] as $suggestion) {
                $this->logCreated(ClubEventCategory::create([
                    'name' => trim($suggestion['name']),
                    'keywords' => array_values($suggestion['keywords']),
                ]));
            }

            $categorizer->assign();
        });

        $count = count($chosen);
        $this->discardSuggestions();
        $this->dispatch('event-categories-changed');

        session()->flash('category-success', $count === 1 ? 'Kategorie wurde angelegt.' : $count.' Kategorien wurden angelegt.');
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $categoryID): void
    {
        $category = ClubEventCategory::query()->findOrFail($categoryID);

        $this->resetForm();
        $this->showForm = true;
        $this->editingCategoryID = $category->categoryID;
        $this->name = $category->name;
        $this->keywords = implode("\n", $category->keywords);
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(EventCategorizer $categorizer): void
    {
        $this->name = trim($this->name);

        $this->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('tb_event_categories', 'name')->ignore($this->editingCategoryID, 'categoryID')],
            'keywords' => ['nullable', 'string', 'max:3000'],
        ], [
            'name.unique' => 'Diese Kategorie gibt es schon.',
        ], [
            'name' => 'Name',
            'keywords' => 'Suchbegriffe',
        ]);

        $keywords = $this->enteredKeywords();

        if (count($keywords) > self::MAX_KEYWORDS) {
            $this->addError('keywords', 'Höchstens '.self::MAX_KEYWORDS.' Suchbegriffe je Kategorie.');

            return;
        }

        DB::transaction(function () use ($keywords, $categorizer) {
            $attributes = ['name' => $this->name, 'keywords' => $keywords];

            if ($this->editingCategoryID) {
                $category = ClubEventCategory::query()->findOrFail($this->editingCategoryID);
                $before = $category->activitySnapshot();
                $category->update($attributes);
                $changes = ActivityLogger::changes($before, $category->activitySnapshot(), ClubEventCategory::ACTIVITY_LABELS);

                if ($changes !== []) {
                    ActivityLogger::log('event.category_updated', 'Terminkategorie „'.$category->name.'“ wurde geändert.', 'ClubEventCategory', $category->categoryID, $changes);
                }
            } else {
                $this->logCreated(ClubEventCategory::create($attributes));
            }

            $categorizer->assign();
        });

        $this->resetForm();
        $this->dispatch('event-categories-changed');

        session()->flash('category-success', 'Kategorie wurde gespeichert.');
    }

    public function delete(int $categoryID, EventCategorizer $categorizer): void
    {
        $category = ClubEventCategory::query()->findOrFail($categoryID);

        DB::transaction(function () use ($category, $categorizer) {
            $category->delete();

            // Verdrängte allgemeinere Kategorien kommen dadurch wieder zum Zug.
            $categorizer->assign();
        });

        ActivityLogger::log('event.category_deleted', 'Terminkategorie „'.$category->name.'“ wurde gelöscht.', 'ClubEventCategory', $category->categoryID);

        if ($this->editingCategoryID === $categoryID) {
            $this->resetForm();
        }

        $this->dispatch('event-categories-changed');

        session()->flash('category-success', 'Kategorie wurde gelöscht. Ihre Termine sehen wieder alle Mitglieder.');
    }

    public function render(EventCategorizer $categorizer): View
    {
        $previewKeywords = $this->showForm ? $this->enteredKeywords() : [];

        return view('livewire.events.categories', [
            'categories' => ClubEventCategory::query()
                ->withCount(['events' => fn ($query) => $query->upcoming()])
                ->orderBy('name')
                ->get(),
            'uncategorizedCount' => ClubEvent::query()->upcoming()->whereDoesntHave('categories')->count(),
            'previewTitles' => $previewKeywords === [] ? null : ClubEvent::query()
                ->upcoming()
                ->orderBy('starts_at')
                ->get()
                ->filter(fn (ClubEvent $event) => $categorizer->categoriesFor($event, [$previewKeywords]) !== [])
                ->pluck('title'),
        ]);
    }

    /**
     * Auch die Termine des letzten Jahres zeigen, was sich wiederholt.
     *
     * @return Collection<int, ClubEvent>
     */
    private function recentEvents(): Collection
    {
        return ClubEvent::query()
            ->where('starts_at', '>=', now()->subYear())
            ->orderBy('starts_at')
            ->get()
            ->toBase();
    }

    /**
     * @return array<int, array{name: string, keywords: list<string>, count: int, examples: list<string>}>
     */
    private function chosenSuggestions(): array
    {
        return array_intersect_key($this->suggestions, array_flip(array_map(intval(...), $this->selected)));
    }

    /**
     * @return list<string>
     */
    private function enteredKeywords(): array
    {
        $lines = array_map(trim(...), preg_split('/\R/u', $this->keywords) ?: []);

        return array_values(array_unique(array_filter($lines, fn (string $line) => EventCategorizer::words($line) !== [])));
    }

    private function logCreated(ClubEventCategory $category): void
    {
        ActivityLogger::log(
            'event.category_created',
            'Terminkategorie „'.$category->name.'“ wurde angelegt.',
            'ClubEventCategory',
            $category->categoryID,
            ActivityLogger::created($category->activitySnapshot(), ClubEventCategory::ACTIVITY_LABELS)
        );
    }

    private function resetForm(): void
    {
        $this->reset(['showForm', 'editingCategoryID', 'name', 'keywords']);
        $this->resetValidation();
    }
}
