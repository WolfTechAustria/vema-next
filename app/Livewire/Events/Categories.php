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
     * @var list<array{name: string, keywords: list<string>, exceptions: list<string>, count: int, titles: list<string>}>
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
     * Eine Ausnahme je Zeile.
     */
    public string $exceptions = '';

    /**
     * Kategorie, deren Termine aufgeklappt sind.
     */
    public ?int $openCategoryID = null;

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
            ClubEventCategory::rules()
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

        $rule = [
            'keywords' => array_values(array_unique(array_merge(...array_column($chosen, 'keywords')))),
            'exceptions' => array_values(array_unique(array_merge(...array_column($chosen, 'exceptions')))),
        ];
        $titles = $this->recentEvents()
            ->filter(fn (ClubEvent $event) => $categorizer->categoriesFor($event, [$rule]) !== [])
            ->pluck('title');

        $merged = [
            'name' => reset($chosen)['name'],
            ...$rule,
            'count' => $titles->count(),
            'titles' => array_values($titles->unique()->all()),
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
            'suggestions.*.exceptions' => ['array', 'max:'.self::MAX_KEYWORDS],
            'suggestions.*.exceptions.*' => ['string', 'max:150'],
        ], [
            'suggestions.*.name.distinct' => 'Dieser Name kommt doppelt vor.',
            'suggestions.*.name.unique' => 'Diese Kategorie gibt es schon.',
        ], [
            'suggestions.*.name' => 'Name',
            'suggestions.*.keywords' => 'Suchbegriffe',
            'suggestions.*.exceptions' => 'Ausnahmen',
        ]);

        DB::transaction(function () use ($validated, $categorizer) {
            foreach ($validated['suggestions'] as $suggestion) {
                $this->logCreated(ClubEventCategory::create([
                    'name' => trim($suggestion['name']),
                    'keywords' => array_values($suggestion['keywords']),
                    'exceptions' => array_values($suggestion['exceptions'] ?? []),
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
        $this->exceptions = implode("\n", $category->exceptions ?? []);
    }

    /**
     * Termine einer Kategorie auf- oder zuklappen.
     */
    public function toggleEvents(int $categoryID): void
    {
        $this->openCategoryID = $this->openCategoryID === $categoryID ? null : $categoryID;
    }

    /**
     * Titel als Ausnahme ins Formular übernehmen; dort zeigt die Vorschau vor
     * dem Speichern, welche Termine noch dazugehören.
     */
    public function addException(int $categoryID, int $eventID): void
    {
        $title = ClubEvent::query()->findOrFail($eventID)->title;

        $this->edit($categoryID);
        $this->exceptions = trim($this->exceptions."\n".$title);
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
            'exceptions' => ['nullable', 'string', 'max:3000'],
        ], [
            'name.unique' => 'Diese Kategorie gibt es schon.',
        ], [
            'name' => 'Name',
            'keywords' => 'Suchbegriffe',
            'exceptions' => 'Ausnahmen',
        ]);

        $rule = $this->enteredRule();

        foreach ($rule as $field => $lines) {
            if (count($lines) > self::MAX_KEYWORDS) {
                $this->addError($field, 'Höchstens '.self::MAX_KEYWORDS.' Zeilen je Kategorie.');

                return;
            }
        }

        DB::transaction(function () use ($rule, $categorizer) {
            $attributes = ['name' => $this->name, ...$rule];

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
        $rule = $this->enteredRule();
        $previewTitles = null;
        $exceptedTitles = collect();

        if ($this->showForm && $rule['keywords'] !== []) {
            $upcoming = ClubEvent::query()->upcoming()->orderBy('starts_at')->get();
            $previewTitles = $this->matchingTitles($upcoming, $rule);
            $exceptedTitles = $this->matchingTitles($upcoming, ['keywords' => $rule['keywords'], 'exceptions' => []])->diffKeys($previewTitles);
        }

        return view('livewire.events.categories', [
            'categories' => ClubEventCategory::query()
                ->withCount(['events' => fn ($query) => $query->upcoming()])
                ->orderBy('name')
                ->get(),
            'uncategorizedCount' => ClubEvent::query()->upcoming()->whereDoesntHave('categories')->count(),
            'openEvents' => $this->openCategoryID === null ? collect() : ClubEvent::query()
                ->upcoming()
                ->whereHas('categories', fn ($query) => $query->where('tb_event_categories.categoryID', $this->openCategoryID))
                ->with('categories')
                ->orderBy('starts_at')
                ->get(),
            'previewTitles' => $previewTitles,
            'exceptedTitles' => $exceptedTitles,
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
     * @return array<int, array{name: string, keywords: list<string>, exceptions: list<string>, count: int, titles: list<string>}>
     */
    private function chosenSuggestions(): array
    {
        return array_intersect_key($this->suggestions, array_flip(array_map(intval(...), $this->selected)));
    }

    /**
     * @param  Collection<int, ClubEvent>  $events
     * @param  array{keywords: list<string>, exceptions: list<string>}  $rule
     * @return Collection<int, string> eventID => Titel
     */
    private function matchingTitles(Collection $events, array $rule): Collection
    {
        return $events
            ->filter(fn (ClubEvent $event) => app(EventCategorizer::class)->categoriesFor($event, [$rule]) !== [])
            ->pluck('title', 'eventID');
    }

    /**
     * @return array{keywords: list<string>, exceptions: list<string>}
     */
    private function enteredRule(): array
    {
        return [
            'keywords' => $this->lines($this->keywords),
            'exceptions' => $this->lines($this->exceptions),
        ];
    }

    /**
     * @return list<string>
     */
    private function lines(string $text): array
    {
        $lines = array_map(trim(...), preg_split('/\R/u', $text) ?: []);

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
        $this->reset(['showForm', 'editingCategoryID', 'name', 'keywords', 'exceptions']);
        $this->resetValidation();
    }
}
