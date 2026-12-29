<?php

use App\Enums\EventResponseStatus;
use App\Livewire\Events\Categories;
use App\Livewire\Events\Index as EventsIndex;
use App\Livewire\MemberPortal\MyEvents;
use App\Models\ClubEvent;
use App\Models\ClubEventCategory;
use App\Models\ClubEventResponse;
use App\Models\ClubEventSource;
use App\Models\Member;
use App\Models\MemberAccount;
use App\Models\MemberDutySettings;
use App\Models\MemberEmail;
use App\Models\User;
use App\Notifications\PushMessage;
use App\Services\EventCategorizer;
use App\Services\EventCategorySuggester;
use App\Services\ExternalCalendarSyncService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/**
 * @param  list<string>  $titles
 * @return Collection<int, ClubEvent>
 */
function eventsTitled(array $titles): Collection
{
    return collect($titles)->map(fn (string $title) => new ClubEvent(['title' => $title]));
}

/**
 * @param  list<string>  $titles
 * @return array<string, int>
 */
function suggestedCategories(array $titles): array
{
    return collect(app(EventCategorySuggester::class)->suggest(eventsTitled($titles)))->pluck('count', 'name')->all();
}

/**
 * Termin anlegen und seiner Kategorie zuordnen.
 *
 * @param  array<string, mixed>  $attributes
 */
function categorizedEvent(string $title, array $attributes = []): ClubEvent
{
    $event = ClubEvent::factory()->create(['title' => $title, ...$attributes]);
    app(EventCategorizer::class)->assign();

    return $event;
}

function memberFeed(Member $member): string
{
    return test()->get(route('member-calendar.ical', MemberDutySettings::forMember($member)->getOrCreateIcalToken()))->assertOk()->getContent();
}

describe('suggestions', function () {
    it('recognises the patterns of a real federation calendar', function () {
        $rounds = fn (string $league) => array_map(fn (int $round) => $round.'. Runde '.$league, range(1, 4));

        $suggestions = suggestedCategories([
            ...$rounds('Bezirksliga LG stehend aufgelegt'),
            ...$rounds('Bezirksliga LG stehend frei'),
            '1. Runde Juniorscup', '2. Runde Juniorscup', '3. Runde Juniorscup',
            'Bundesliga', 'Bundesliga', 'Bundesliga', 'Bundesliga u. Jugendbundesliga 1/8, 1/4 Finale LG',
            'Tiroler Meisterschaft stehend aufgelegt', 'Tiroler Meisterschaft Mixed Bewerbe', 'Tiroler Meisterschaften Luftpistole',
            'Qualifikation zur Österr. Meisterschaft', 'Österreichische Meisterschaften LG und LP',
            'TLSB Jahreshauptversammlung', 'Bez. Jahreshauptversammlung',
            'Grand Prix of Tyrol', 'Bezirksschützenkönig 2027',
        ]);

        expect($suggestions)->toEqual([
            'Bezirksliga LG stehend aufgelegt' => 4,
            'Bezirksliga LG stehend frei' => 4,
            'Bundesliga' => 4,
            'Juniorscup' => 3,
            'Tiroler Meisterschaft' => 3,
            'Jahreshauptversammlung' => 2,
            'Meisterschaft' => 2,
        ]);
    });

    it('suggests nothing without a pattern', function () {
        expect(suggestedCategories(['Sommerfest', 'Vorstandssitzung', 'Ausflug nach Wien', '2027']))->toBe([])
            ->and(suggestedCategories([]))->toBe([]);
    });

    it('uses the categories supplied by the calendar', function () {
        $events = collect(['Anna', 'Berta'])->map(fn (string $title) => new ClubEvent(['title' => $title, 'external_categories' => ['Geburtstage']]));

        expect(app(EventCategorySuggester::class)->suggest($events)[0])->name->toBe('Geburtstage')->count->toBe(2);
    });

    it('skips what existing categories already cover', function () {
        $events = eventsTitled(['Jugendprobe', 'Jugendprobe', 'Jugendprobe']);

        expect(app(EventCategorySuggester::class)->suggest($events, [['keywords' => ['Jugendprobe'], 'exceptions' => []]]))->toBe([]);
    });

    it('keeps meetings out of other categories and names overlaps', function () {
        $suggestions = collect(app(EventCategorySuggester::class)->suggest(eventsTitled([
            'OSM + Jugendsportleitersitzung', 'Jugendbundesliga', 'Jugend-Landesliga', 'Tiroler Meisterschaft LP',
            'Tiroler Meisterschaft Mixed', 'Tiroler Meisterschaft Int. Klassen, Jugend 2',
        ])))->keyBy('name');

        expect($suggestions['Jugend'])
            ->exceptions->toBe(['*sitzung'])
            ->titles->toBe(['Jugendbundesliga', 'Jugend-Landesliga', 'Tiroler Meisterschaft Int. Klassen, Jugend 2 (auch in Tiroler Meisterschaft)'])
            ->and($suggestions['Tiroler Meisterschaft'])->count->toBe(3)->exceptions->toBe([]);
    });
});

describe('assignment', function () {
    it('matches whole words, spellings and several keywords', function (string $title, array $keywords, bool $matches) {
        expect(app(EventCategorizer::class)->matches($title, $keywords))->toBe($matches);
    })->with([
        'inside a word' => ['Jugendbundesliga', ['Bundesliga'], false],
        'plural' => ['Tiroler Meisterschaften LG', ['Tiroler Meisterschaft'], true],
        'word missing' => ['Tiroler Schützentag', ['Tiroler Meisterschaft'], false],
        'case and umlauts' => ['ÖSTERREICHISCHE MEISTERSCHAFT', ['österr. meisterschaft'], true],
        'short words are exact' => ['LGB Treffen', ['LG'], false],
        'second keyword' => ['TM Juniors', ['Tiroler Meisterschaft', 'TM'], true],
        'asterisk inside a word' => ['Jugendsportleitersitzung', ['*sitzung'], true],
        'asterisk needs the word' => ['Jugendlager', ['*sitzung'], false],
        'empty keyword' => ['Probe', ['–', '', '*'], false],
    ]);

    it('lets an event belong to several categories but prefers the more precise one', function () {
        foreach (['Bundesliga', 'Jugend', 'Meisterschaft', 'Tiroler Meisterschaft'] as $name) {
            ClubEventCategory::factory()->named($name)->create();
        }

        $names = fn (ClubEvent $event) => $event->categories()->orderBy('name')->pluck('name')->all();

        expect($names(categorizedEvent('Bundesliga u. Jugendbundesliga')))->toBe(['Bundesliga', 'Jugend'])
            ->and($names(categorizedEvent('Tiroler Meisterschaft LP')))->toBe(['Tiroler Meisterschaft'])
            ->and($names(categorizedEvent('Wiener Meisterschaft')))->toBe(['Meisterschaft']);
    });

    it('assigns imported events and keeps member responses', function () {
        $category = ClubEventCategory::factory()->named('Bezirksliga')->create();
        $supplied = ClubEventCategory::factory()->named('Jugendarbeit')->create();
        $day = now()->addDays(10)->format('Ymd');
        $calendar = fn (string $extra = '') => implode("\r\n", [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Test//DE',
            'BEGIN:VEVENT', 'UID:a', 'DTSTAMP:20261001T080000Z', 'DTSTART;VALUE=DATE:'.$day, 'SUMMARY:1. Runde Bezirksliga', 'END:VEVENT',
            ...($extra === '' ? [] : ['BEGIN:VEVENT', 'UID:b', 'DTSTAMP:20261001T080000Z', 'DTSTART;VALUE=DATE:'.$day, 'SUMMARY:Zeltlager', $extra, 'END:VEVENT']),
            'END:VCALENDAR',
        ]);
        $body = $calendar();
        Http::fake(function () use (&$body) {
            return Http::response($body, 200, ['Content-Type' => 'text/calendar']);
        });
        $source = ClubEventSource::factory()->withRsvp()->create();
        app(ExternalCalendarSyncService::class)->sync($source);

        $event = ClubEvent::query()->sole();
        $member = Member::create(['gender' => 'w', 'name' => 'Anna', 'surname' => 'Huber', 'active' => 1]);
        ClubEventResponse::create(['eventID' => $event->eventID, 'memberID' => $member->memberID, 'status' => EventResponseStatus::Attending]);

        $body = $calendar('CATEGORIES:Jugendarbeit,Sommer');
        app(ExternalCalendarSyncService::class)->sync($source);

        expect($category->events()->pluck('title')->all())->toBe(['1. Runde Bezirksliga'])
            ->and($supplied->events()->pluck('title')->all())->toBe(['Zeltlager'])
            ->and(ClubEventResponse::query()->count())->toBe(1);
    });
});

describe('administration', function () {
    beforeEach(fn () => $this->actingAs(User::factory()->admin()->create()));

    it('suggests, renames and creates categories', function () {
        foreach (['1. Runde Bezirksliga', '2. Runde Bezirksliga', '3. Runde Bezirksliga', 'Sommerfest'] as $title) {
            ClubEvent::factory()->create(['title' => $title]);
        }

        Livewire::test(Categories::class)
            ->call('suggest')
            ->assertSee('3 Termine')
            ->set('suggestions.0.name', 'Rundenwettkampf')
            ->call('acceptSuggestions')
            ->assertHasNoErrors()
            ->assertDispatched('event-categories-changed')
            ->assertSee('Rundenwettkampf')
            ->assertSee('1 anstehender Termin hat');

        expect(ClubEventCategory::sole())->keywords->toBe(['Bezirksliga'])
            ->and(ClubEventCategory::sole()->events()->count())->toBe(3);
    });

    it('merges suggestions into one category', function () {
        foreach (['Jugendprobe', 'Jugendprobe', 'Jugendprobe', 'Kinderprobe', 'Kinderprobe', 'Kinderprobe'] as $title) {
            ClubEvent::factory()->create(['title' => $title]);
        }

        Livewire::test(Categories::class)
            ->call('suggest')
            ->assertCount('suggestions', 2)
            ->call('mergeSelected')
            ->assertCount('suggestions', 1)
            ->assertSet('suggestions.0.count', 6)
            ->call('acceptSuggestions')
            ->assertHasNoErrors();

        expect(ClubEventCategory::sole()->events()->count())->toBe(6);
    });

    it('rejects a name that already exists', function () {
        ClubEventCategory::factory()->create(['name' => 'Jugendprobe', 'keywords' => []]);
        ClubEvent::factory()->count(3)->create(['title' => 'Jugendprobe']);

        Livewire::test(Categories::class)
            ->call('suggest')
            ->call('acceptSuggestions')
            ->assertHasErrors('suggestions.0.name');
    });

    it('creates, changes and deletes a category by hand', function () {
        $event = ClubEvent::factory()->create(['title' => 'TM Juniors']);

        $component = Livewire::test(Categories::class)
            ->call('create')
            ->set('name', 'Tiroler Meisterschaft')
            ->set('keywords', "Tiroler Meisterschaft\n TM \n\n")
            ->assertSee('1 anstehender Termin passt')
            ->call('save')
            ->assertHasNoErrors();

        $category = ClubEventCategory::sole();
        expect($category->keywords)->toBe(['Tiroler Meisterschaft', 'TM'])
            ->and($event->categories()->count())->toBe(1);

        $component->call('edit', $category->categoryID)->set('keywords', 'Landesmeisterschaft')->call('save')->assertHasNoErrors();
        expect($event->categories()->count())->toBe(0);

        $component->call('delete', $category->categoryID);
        expect(ClubEventCategory::query()->count())->toBe(0)
            ->and(ClubEvent::query()->count())->toBe(1);
    });

    it('turns an event into an exception', function () {
        ClubEventCategory::factory()->named('Tiroler Meisterschaft')->create();
        $youth = ClubEventCategory::factory()->named('Jugend')->create();
        categorizedEvent('Tiroler Meisterschaft Jugend 2');
        $meeting = categorizedEvent('Jugendsportleitersitzung');

        Livewire::test(Categories::class)
            ->call('toggleEvents', $youth->categoryID)
            ->assertSee('Jugendsportleitersitzung')
            ->assertSee('auch in Tiroler Meisterschaft')
            ->call('addException', $youth->categoryID, $meeting->eventID)
            ->assertSet('exceptions', 'Jugendsportleitersitzung')
            ->assertSee('1 ausgenommen')
            ->call('save')
            ->assertHasNoErrors();

        expect($youth->refresh()->exceptions)->toBe(['Jugendsportleitersitzung'])
            ->and($youth->events()->pluck('title')->all())->toBe(['Tiroler Meisterschaft Jugend 2'])
            ->and($meeting->categories()->count())->toBe(0);
    });

    it('offers suggestions after adding a calendar', function () {
        $day = now()->addDays(10)->format('Ymd');
        $events = array_map(fn (int $round) => implode("\r\n", ['BEGIN:VEVENT', 'UID:r'.$round, 'DTSTAMP:20261001T080000Z', 'DTSTART;VALUE=DATE:'.$day, 'SUMMARY:'.$round.'. Runde Bezirksliga', 'END:VEVENT']), [1, 2, 3]);
        Http::fake(['*' => Http::response(implode("\r\n", ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Test//DE', ...$events, 'END:VCALENDAR']))]);

        Livewire::test(EventsIndex::class)
            ->set('sourceName', 'Verband')
            ->set('sourceUrl', 'https://1.1.1.1/kalender.ics')
            ->call('saveSource')
            ->assertHasNoErrors()
            ->assertDispatched('suggest-event-categories');
    });

    it('keeps the category chosen for an own event', function () {
        $training = ClubEventCategory::factory()->named('Training')->create();
        $party = ClubEventCategory::factory()->named('Fest')->create();

        $form = fn (string $title, string $category) => Livewire::test(EventsIndex::class)
            ->set('title', $title)
            ->set('startDate', now()->addWeek()->format('Y-m-d'))
            ->set('startTime', '19:00')
            ->set('category', $category)
            ->call('saveEvent');

        $form('Training Kinder', 'auto')->assertHasNoErrors();
        $form('Training mit Grillen', (string) $party->categoryID)->assertHasNoErrors();
        $form('Training Pflicht', 'none')->assertHasNoErrors();
        $form('Training falsch', '9999')->assertHasErrors('category');

        app(EventCategorizer::class)->assign();

        $names = ClubEvent::query()->with('categories')->get()->mapWithKeys(fn (ClubEvent $event) => [$event->title => $event->categories->pluck('name')->all()])->all();

        expect($names)->toEqual(['Training Kinder' => ['Training'], 'Training mit Grillen' => ['Fest'], 'Training Pflicht' => []]);

        Livewire::test(EventsIndex::class)
            ->call('editEvent', ClubEvent::query()->where('title', 'Training mit Grillen')->value('eventID'))
            ->assertSet('category', (string) $party->categoryID);
    });

    it('applies the category to every event of a series', function () {
        $category = ClubEventCategory::factory()->create();
        $start = now()->addWeek();

        Livewire::test(EventsIndex::class)
            ->set('title', 'Probe')
            ->set('startDate', $start->format('Y-m-d'))
            ->set('startTime', '19:00')
            ->set('repeat', 'weekly')
            ->set('repeatWeekdays', [(string) $start->dayOfWeekIso])
            ->set('repeatEnd', 'count')
            ->set('repeatCount', '3')
            ->set('category', (string) $category->categoryID)
            ->call('saveEvent')
            ->assertHasNoErrors();

        expect($category->events()->count())->toBe(3);
    });

    it('does not push new events of a category the member does not want', function () {
        config(['webpush.vapid.public_key' => 'BPublicTestKey', 'webpush.vapid.private_key' => 'privateTestKey']);
        Notification::fake();
        $category = ClubEventCategory::factory()->named('Bezirksliga')->create();

        $accounts = collect(['Huber', 'Maier'])->mapWithKeys(function (string $surname) {
            $member = Member::create(['gender' => 'w', 'name' => 'Anna', 'surname' => $surname, 'active' => 1]);
            MemberEmail::create(['memberID' => $member->memberID, 'email' => $surname.'@example.test']);
            $account = MemberAccount::create(['memberID' => $member->memberID, 'email' => $surname.'@example.test']);
            $account->updatePushSubscription('https://push.example.test/'.$surname, 'p256dh-key', 'auth-token', 'aes128gcm');

            return [$surname => $account];
        });
        Member::query()->where('surname', 'Huber')->sole()->hiddenEventCategories()->attach($category);

        Livewire::test(EventsIndex::class)
            ->set('title', 'Bezirksliga Finale')
            ->set('startDate', now()->addWeek()->format('Y-m-d'))
            ->set('startTime', '19:00')
            ->call('saveEvent')
            ->assertHasNoErrors();

        Notification::assertSentTo($accounts['Maier'], PushMessage::class);
        Notification::assertNotSentTo($accounts['Huber'], PushMessage::class);
    });
});

describe('member portal', function () {
    it('hides deselected categories in the list and the subscription', function () {
        $category = ClubEventCategory::factory()->named('Bezirksliga')->create();
        categorizedEvent('Bezirksliga Runde');
        categorizedEvent('Sommerfest');
        $member = loginPortalMember();

        expect(memberFeed($member))->toContain('Bezirksliga Runde')->toContain('Sommerfest');

        Livewire::test(MyEvents::class)
            ->assertSee('Was interessiert dich?')
            ->assertSee('Bezirksliga Runde')
            ->call('toggleCategory', $category->categoryID)
            ->assertDontSee('Bezirksliga Runde')
            ->assertSee('Sommerfest')
            ->assertSee('1 Termin ausgeblendet')
            ->set('showHidden', true)
            ->assertSee('Bezirksliga Runde');

        expect(memberFeed($member))->not->toContain('Bezirksliga Runde')->toContain('Sommerfest');

        Livewire::test(MyEvents::class)->call('toggleCategory', $category->categoryID)->assertSee('Bezirksliga Runde');
        expect(memberFeed($member))->toContain('Bezirksliga Runde');
    });

    it('always keeps events that concern the member', function () {
        ClubEventCategory::factory()->named('Sitzung')->create();
        ClubEventCategory::factory()->named('Jugend')->create();
        $member = loginPortalMember();

        categorizedEvent('Sitzung für alle');
        categorizedEvent('Sitzung persönlich')->members()->attach($member->memberID);
        ClubEventResponse::create(['eventID' => categorizedEvent('Sitzung zugesagt')->eventID, 'memberID' => $member->memberID, 'status' => EventResponseStatus::Attending]);

        Livewire::test(MyEvents::class)->call('chooseAllCategories', false);

        ClubEventCategory::factory()->named('Training')->create();
        categorizedEvent('Training neu');
        categorizedEvent('Sitzung mit Training');

        expect(memberFeed($member))
            ->not->toContain('Sitzung für alle')
            ->toContain('Sitzung persönlich')
            ->toContain('Sitzung zugesagt')
            ->toContain('Training neu')
            ->toContain('Sitzung mit Training');

        Livewire::test(MyEvents::class)->call('chooseAllCategories', true);
        expect(memberFeed($member))->toContain('Sitzung für alle');
    });

    it('does not affect other members', function () {
        $category = ClubEventCategory::factory()->named('Bezirksliga')->create();
        categorizedEvent('Bezirksliga Runde');
        $other = Member::create(['gender' => 'w', 'name' => 'Anna', 'surname' => 'Huber', 'active' => 1]);
        loginPortalMember();

        Livewire::test(MyEvents::class)->call('toggleCategory', $category->categoryID);

        expect(memberFeed($other))->toContain('Bezirksliga Runde');
    });

    it('still needs the external calendar to be switched on', function () {
        ClubEventCategory::factory()->named('Bezirksliga')->create();
        $source = ClubEventSource::factory()->create();
        categorizedEvent('Bezirksliga Runde', ['sourceID' => $source->sourceID, 'external_uid' => 'a']);
        $member = loginPortalMember();

        Livewire::test(MyEvents::class)->assertSee('noch nicht im Abo');
        expect(memberFeed($member))->not->toContain('Bezirksliga Runde');

        Livewire::test(MyEvents::class)->call('toggleSourceSubscription', $source->sourceID)->assertDontSee('noch nicht im Abo');
        expect(memberFeed($member))->toContain('Bezirksliga Runde');
    });

    it('looks as before without categories', function () {
        ClubEvent::factory()->create();
        loginPortalMember();

        Livewire::test(MyEvents::class)->assertSee('Kalender-Abo')->assertDontSee('Was interessiert dich?')->assertDontSee('ausgeblendet');
    });
});
