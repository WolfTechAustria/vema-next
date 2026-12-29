<?php

namespace App\Services;

use App\Models\ClubEvent;
use App\Models\ClubEventCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Ordnet Termine anhand der Suchbegriffe ihrer Kategorie zu. Termine mit
 * selbst gewählter Kategorie (category_mode „manual“) bleiben unberührt.
 */
class EventCategorizer
{
    /**
     * Kurze Wörter wie LG, LP oder TM müssen ganz übereinstimmen.
     */
    private const WHOLE_WORD_LENGTH = 3;

    /**
     * @var array<string, list<string>>
     */
    private static array $words = [];

    /**
     * Alle oder die gewählten automatischen Termine neu zuordnen.
     *
     * @param  (callable(Builder<ClubEvent>): mixed)|null  $constrain
     */
    public function assign(?callable $constrain = null): void
    {
        $keywords = ClubEventCategory::query()->orderBy('categoryID')->get()
            ->mapWithKeys(fn (ClubEventCategory $category) => [$category->categoryID => $category->keywords])
            ->all();

        ClubEvent::query()
            ->where('category_mode', ClubEvent::CATEGORY_AUTO)
            ->when($constrain !== null, $constrain)
            ->with('categories')
            ->chunkById(200, function (Collection $events) use ($keywords) {
                foreach ($events as $event) {
                    $categoryIDs = $this->categoriesFor($event, $keywords);

                    if ($event->categories->pluck('categoryID')->sort()->values()->all() !== $categoryIDs) {
                        $event->categories()->sync($categoryIDs);
                    }
                }
            }, 'eventID');
    }

    /**
     * Auswahl im Terminformular anwenden: „auto“, „none“ oder eine Kategorie.
     *
     * @param  callable(Builder<ClubEvent>): mixed  $constrain
     */
    public function choose(string $choice, callable $constrain): void
    {
        if ($choice === ClubEvent::CATEGORY_AUTO) {
            $this->assign($constrain);

            return;
        }

        ClubEvent::query()
            ->tap($constrain)
            ->get()
            ->each(fn (ClubEvent $event) => $event->categories()->sync($choice === 'none' ? [] : [(int) $choice]));
    }

    /**
     * Passende Kategorien. Der genauere Begriff gewinnt: „Tiroler
     * Meisterschaft“ verdrängt „Meisterschaft“, sonst bliebe ein Termin trotz
     * Abwahl der einen über die andere Kategorie sichtbar.
     *
     * @param  array<int, list<string>>  $categories  Suchbegriffe je Kategorie
     * @return list<int> Schlüssel der Kategorien
     */
    public function categoriesFor(ClubEvent $event, array $categories): array
    {
        $texts = [$event->title, ...($event->external_categories ?? [])];

        $matched = array_filter(array_map(
            fn (array $keywords) => array_filter(
                $keywords,
                fn (string $keyword) => array_any($texts, fn (string $text) => $this->matches($text, [$keyword]))
            ),
            $categories
        ));

        $isMorePrecise = fn (string $precise, string $general) => $this->matches($precise, [$general]) && ! $this->matches($general, [$precise]);

        return array_keys(array_filter($matched, fn (array $keywords, int $key) => array_any(
            $keywords,
            fn (string $keyword) => ! array_any(
                $matched,
                fn (array $others, int $otherKey) => $otherKey !== $key && array_any($others, fn (string $other) => $isMorePrecise($other, $keyword))
            )
        ), ARRAY_FILTER_USE_BOTH));
    }

    /**
     * Trifft, wenn alle Wörter mindestens eines Suchbegriffs vorkommen –
     * jeweils am Wortanfang, „Bundesliga“ also nicht in „Jugendbundesliga“.
     *
     * @param  list<string>  $keywords
     */
    public function matches(string $text, array $keywords): bool
    {
        $words = self::words($text);

        foreach ($keywords as $keyword) {
            $wanted = self::words($keyword);

            if ($wanted !== [] && array_all($wanted, fn (string $word) => $this->contains($words, $word))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Wörter in Kleinbuchstaben ohne Satzzeichen und Umlaute.
     *
     * @return list<string>
     */
    public static function words(string $text): array
    {
        if (count(self::$words) > 20000) {
            self::$words = [];
        }

        return self::$words[$text] ??= preg_split('/[^\pL\pN]+/u', Str::lower(Str::transliterate($text)), flags: PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /**
     * @param  list<string>  $words
     */
    private function contains(array $words, string $wanted): bool
    {
        return strlen($wanted) <= self::WHOLE_WORD_LENGTH
            ? in_array($wanted, $words, true)
            : array_any($words, fn (string $word) => str_starts_with($word, $wanted));
    }
}
