<?php

namespace App\Services;

use App\Models\ClubEvent;
use Illuminate\Support\Collection;

/**
 * Erkennt Muster in Termintiteln und schlägt daraus Kategorien vor: zuerst
 * mitgelieferte iCal-Kategorien, dann gleiche Titel („1. Runde Bezirksliga
 * LP“, „2. Runde Bezirksliga LP“), dann gemeinsame Wörter der übrigen Titel.
 */
class EventCategorySuggester
{
    public const MAX_SUGGESTIONS = 15;

    private const MIN_EQUAL_TITLES = 3;

    private const MIN_COMMON_WORDS = 2;

    /**
     * Kürzere gemeinsame Einzelwörter („Cup“, „alle“) sagen zu wenig aus.
     */
    private const MIN_WORD_LENGTH = 6;

    private const MAX_PHRASE_WORDS = 4;

    /**
     * Wörter, die nur die laufende Nummer eines Termins beschreiben.
     */
    private const COUNTERS = 'runde|rd|spieltag|durchgang|termin|teil|woche|kw|einheit|tag';

    /**
     * @var list<string>
     */
    private const FILLERS = ['der', 'die', 'das', 'den', 'dem', 'des', 'und', 'u', 'oder', 'mit', 'fur', 'im', 'in', 'am', 'an', 'zur', 'zum', 'von', 'vom', 'of', 'the', 'bei', 'auf'];

    public function __construct(private EventCategorizer $categorizer) {}

    /**
     * @param  Collection<int, ClubEvent>  $events
     * @param  list<list<string>>  $existingKeywords  Suchbegriffe bestehender Kategorien
     * @return list<array{name: string, keywords: list<string>, count: int, examples: list<string>}>
     */
    public function suggest(Collection $events, array $existingKeywords = []): array
    {
        $open = $events->filter(fn (ClubEvent $event) => $this->categorizer->categoriesFor($event, $existingKeywords) === []);
        $keywords = [];

        foreach ([$this->suppliedCategories(...), $this->equalTitles(...), $this->commonPhrases(...)] as $find) {
            foreach ($find($open) as $keyword) {
                $remaining = $open->filter(fn (ClubEvent $event) => $this->categorizer->categoriesFor($event, [[$keyword]]) === []);

                if ($remaining->count() < $open->count()) {
                    $keywords[] = [$keyword];
                    $open = $remaining;
                }
            }
        }

        $suggestions = $this->describe($events, $keywords, $existingKeywords);

        usort($suggestions, fn (array $a, array $b) => [$b['count'], $a['name']] <=> [$a['count'], $b['name']]);

        return array_slice($suggestions, 0, self::MAX_SUGGESTIONS);
    }

    /**
     * Anzahl und Beispiele so, wie die Termine nach dem Übernehmen zugeordnet wären.
     *
     * @param  Collection<int, ClubEvent>  $events
     * @param  list<list<string>>  $keywords
     * @param  list<list<string>>  $existingKeywords
     * @return list<array{name: string, keywords: list<string>, count: int, examples: list<string>}>
     */
    private function describe(Collection $events, array $keywords, array $existingKeywords): array
    {
        $titles = [];

        foreach ($events as $event) {
            foreach ($this->categorizer->categoriesFor($event, [...$keywords, ...$existingKeywords]) as $index) {
                $titles[$index][] = $event->title;
            }
        }

        $suggestions = [];

        foreach ($keywords as $index => $categoryKeywords) {
            if (count($titles[$index] ?? []) >= self::MIN_COMMON_WORDS) {
                $suggestions[] = [
                    'name' => $categoryKeywords[0],
                    'keywords' => $categoryKeywords,
                    'count' => count($titles[$index]),
                    'examples' => array_slice(array_values(array_unique($titles[$index])), 0, 3),
                ];
            }
        }

        return $suggestions;
    }

    /**
     * @param  Collection<int, ClubEvent>  $events
     * @return list<string>
     */
    private function suppliedCategories(Collection $events): array
    {
        return array_values($events
            ->flatMap(fn (ClubEvent $event) => $event->external_categories ?? [])
            ->countBy()
            ->filter(fn (int $count) => $count >= self::MIN_COMMON_WORDS)
            ->sortDesc()
            ->keys()
            ->map(strval(...))
            ->all());
    }

    /**
     * Längere Titel zuerst, damit „Training Jugend“ nicht in „Training“ aufgeht.
     *
     * @param  Collection<int, ClubEvent>  $events
     * @return list<string>
     */
    private function equalTitles(Collection $events): array
    {
        $titles = $events
            ->map(fn (ClubEvent $event) => $this->withoutCounters($event->title))
            ->filter(fn (string $title) => $title !== '');

        return array_values($titles
            ->groupBy(fn (string $title) => implode(' ', EventCategorizer::words($title)))
            ->filter(fn (Collection $group) => $group->count() >= self::MIN_EQUAL_TITLES)
            ->map(fn (Collection $group) => (string) $group->first())
            ->sortByDesc(fn (string $title) => count(EventCategorizer::words($title)))
            ->all());
    }

    /**
     * Gemeinsame Wortfolgen der Titel. Jede Folge gilt so, wie sie im
     * kürzesten Titel steht, damit Ein- und Mehrzahl zusammenfinden.
     *
     * @param  Collection<int, ClubEvent>  $events
     * @return list<string>
     */
    private function commonPhrases(Collection $events): array
    {
        $phrases = [];

        foreach ($events as $event) {
            foreach ($this->phrases($this->withoutCounters($event->title)) as $phrase) {
                $phrases[mb_strtolower($phrase)] ??= $phrase;
            }
        }

        $candidates = [];

        $titlesByWord = [];

        foreach ($phrases as $phrase) {
            // Titel je Wort nur einmal suchen, Wortfolgen sind deren Schnittmenge.
            $sets = [];

            foreach (EventCategorizer::words($phrase) as $word) {
                $sets[] = $titlesByWord[$word] ??= $events
                    ->filter(fn (ClubEvent $event) => $this->categorizer->matches($event->title, [$word]))
                    ->map(fn () => true)
                    ->all();
            }

            $titles = count(array_intersect_key(...$sets));

            if ($titles >= self::MIN_COMMON_WORDS) {
                $candidates[] = ['phrase' => $phrase, 'titles' => $titles, 'words' => count(EventCategorizer::words($phrase))];
            }
        }

        // Häufige zuerst; bei gleich vielen Treffern die genauere und dann die kürzere Schreibweise.
        usort($candidates, fn (array $a, array $b) => [$b['titles'], $b['words'], mb_strlen($a['phrase'])] <=> [$a['titles'], $a['words'], mb_strlen($b['phrase'])]);

        $largeCandidates = array_filter($candidates, fn (array $candidate) => $candidate['words'] > 1 && $candidate['titles'] >= self::MIN_EQUAL_TITLES);
        $ordered = [];

        foreach ($candidates as $candidate) {
            // Große genauere Gruppen („Tiroler Meisterschaft“) vor der allgemeinen („Meisterschaft“).
            foreach ($largeCandidates as $other) {
                if ($other['words'] > $candidate['words'] && $this->categorizer->matches($other['phrase'], [$candidate['phrase']])) {
                    $ordered[] = $other['phrase'];
                }
            }

            $ordered[] = $candidate['phrase'];
        }

        return array_values(array_unique($ordered));
    }

    /**
     * @return list<string>
     */
    private function phrases(string $title): array
    {
        $phrases = [];

        foreach (preg_split('/\s*(?:[,;:+\/()|]|\s[-–]\s)\s*/u', $title, flags: PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
            $words = explode(' ', $part);

            for ($start = 0; $start < count($words); $start++) {
                for ($length = 1; $length <= self::MAX_PHRASE_WORDS && $start + $length <= count($words); $length++) {
                    $phrase = array_slice($words, $start, $length);

                    if ($this->isMeaningful($phrase)) {
                        $phrases[] = trim(implode(' ', $phrase), '.');
                    }
                }
            }
        }

        return $phrases;
    }

    /**
     * @param  list<string>  $words
     */
    private function isMeaningful(array $words): bool
    {
        $first = EventCategorizer::words($words[0]);
        $last = EventCategorizer::words($words[count($words) - 1]);

        if ($first === [] || $last === [] || in_array($first[0], self::FILLERS, true) || in_array($last[0], self::FILLERS, true)) {
            return false;
        }

        // Hauptwort am Ende, sonst entstehen Namen wie „Tiroler“.
        return preg_match('/^\p{Lu}/u', $words[count($words) - 1]) === 1
            && ! str_ends_with($last[0], 'er')
            && array_any($words, fn (string $word) => mb_strlen($word) >= self::MIN_WORD_LENGTH);
    }

    /**
     * „3. Runde Bezirksliga LP 2027“ → „Bezirksliga LP“.
     */
    private function withoutCounters(string $title): string
    {
        $title = preg_replace([
            '/\b\d{1,2}\.\s?\d{1,2}\.(?:\s?\d{2,4})?/u',
            '/\b\d{1,3}\.?\s*(?:'.self::COUNTERS.')\b/iu',
            '/\b(?:'.self::COUNTERS.')\s*\d{1,3}\b/iu',
            '/\b(?:19|20)\d{2}(?:\/\d{2,4})?\b/u',
            '/(?<![\pL\d])\d{1,3}\.(?=\s)/u',
            '/[#№]\s*\d+/u',
        ], ' ', $title) ?? $title;

        return trim((string) preg_replace('/\s+/u', ' ', $title), " \t\n\r\0\x0B-–:,;/+|");
    }
}
