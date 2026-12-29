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
     * @var list<string>
     */
    private const MEETINGS = ['*sitzung', '*versammlung', '*besprechung', '*konferenz'];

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
     * @param  array<int, array{keywords: list<string>, exceptions: list<string>}>  $existingRules  Regeln bestehender Kategorien
     * @return list<array{name: string, keywords: list<string>, exceptions: list<string>, count: int, titles: list<string>}>
     */
    public function suggest(Collection $events, array $existingRules = []): array
    {
        $open = $events->filter(fn (ClubEvent $event) => $this->categorizer->categoriesFor($event, $existingRules) === []);
        $rules = [];

        foreach ([$this->suppliedCategories(...), $this->equalTitles(...), $this->commonPhrases(...)] as $find) {
            foreach ($find($open) as $keyword) {
                $rule = ['keywords' => [$keyword], 'exceptions' => $this->meetingExceptions($events, $keyword)];
                $remaining = $open->filter(fn (ClubEvent $event) => $this->categorizer->categoriesFor($event, [$rule]) === []);

                if ($remaining->count() < $open->count()) {
                    $rules[] = $rule;
                    $open = $remaining;
                }
            }
        }

        $suggestions = $this->describe($events, $rules, $existingRules);

        usort($suggestions, fn (array $a, array $b) => [$b['count'], $a['name']] <=> [$a['count'], $b['name']]);

        return array_slice($suggestions, 0, self::MAX_SUGGESTIONS);
    }

    /**
     * Sitzungen betreffen meist nur Funktionäre: „Jugendsportleitersitzung“
     * soll nicht bei „Jugend“ landen.
     *
     * @param  Collection<int, ClubEvent>  $events
     * @return list<string>
     */
    private function meetingExceptions(Collection $events, string $keyword): array
    {
        if ($this->categorizer->matches($keyword, self::MEETINGS)) {
            return [];
        }

        $titles = $events->pluck('title')->filter(fn (string $title) => $this->categorizer->matches($title, [$keyword]));
        $exceptions = array_values(array_filter(
            self::MEETINGS,
            fn (string $meeting) => $titles->contains(fn (string $title) => $this->categorizer->matches($title, [$meeting]))
        ));

        $others = $titles->reject(fn (string $title) => $this->categorizer->matches($title, $exceptions));

        return $others->count() >= self::MIN_COMMON_WORDS ? $exceptions : [];
    }

    /**
     * Anzahl und Titel so, wie die Termine nach dem Übernehmen zugeordnet
     * wären. Gehört ein Termin auch zu anderen Kategorien, stehen sie dabei.
     *
     * @param  Collection<int, ClubEvent>  $events
     * @param  list<array{keywords: list<string>, exceptions: list<string>}>  $rules
     * @param  array<int, array{keywords: list<string>, exceptions: list<string>}>  $existingRules
     * @return list<array{name: string, keywords: list<string>, exceptions: list<string>, count: int, titles: list<string>}>
     */
    private function describe(Collection $events, array $rules, array $existingRules): array
    {
        $titles = [];

        foreach ($events as $event) {
            $indexes = $this->categorizer->categoriesFor($event, [...$rules, ...array_values($existingRules)]);

            foreach ($indexes as $index) {
                $others = array_filter($indexes, fn (int $other) => $other !== $index && isset($rules[$other]));
                $names = array_map(fn (int $other) => $rules[$other]['keywords'][0], $others);

                $titles[$index][] = $event->title.($names === [] ? '' : ' (auch in '.implode(', ', $names).')');
            }
        }

        $suggestions = [];

        foreach ($rules as $index => $rule) {
            if (count($titles[$index] ?? []) >= self::MIN_COMMON_WORDS) {
                $suggestions[] = [
                    'name' => $rule['keywords'][0],
                    ...$rule,
                    'count' => count($titles[$index]),
                    'titles' => array_values(array_unique($titles[$index])),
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
