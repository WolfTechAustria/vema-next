<div class="space-y-6">

    <div>
        <h2 class="text-2xl font-bold tracking-tight">
            Termine
        </h2>

        <p class="mt-1 text-sm text-slate-500">
            Vereinstermine planen und Zu- und Absagen der Mitglieder einsehen.
        </p>
    </div>

    @include('partials.flash-messages')

    <div class="grid gap-6 lg:grid-cols-2">

        <section class="h-fit rounded-xl border border-slate-200 bg-white p-6 shadow-sm">

            <div class="flex items-center justify-between">

                <h3 class="text-lg font-semibold">
                    {{ $editingEventID ? 'Termin bearbeiten' : 'Neuer Termin' }}
                </h3>

                @if($editingEventID)
                    <button
                        type="button"
                        wire:click="cancelEdit"
                        class="text-sm font-medium text-slate-500 hover:text-slate-800"
                    >
                        Abbrechen
                    </button>
                @endif

            </div>

            <form wire:submit="saveEvent" class="mt-4 space-y-4">

                @if($editingSeriesID)
                    <div class="rounded-lg border border-violet-200 bg-violet-50 p-3 text-sm">
                        <div class="font-medium text-violet-900">
                            Termin einer Serie
                            @if($editingSeriesDescription)
                                <span class="font-normal">({{ $editingSeriesDescription }})</span>
                            @endif
                        </div>

                        <div class="mt-2 flex flex-col gap-1 sm:flex-row sm:gap-5">
                            <label class="flex items-center gap-2">
                                <input type="radio" wire:model.live="editScope" value="single" class="h-4 w-4 border-slate-300">
                                Nur diesen Termin ändern
                            </label>

                            <label class="flex items-center gap-2">
                                <input type="radio" wire:model.live="editScope" value="following" class="h-4 w-4 border-slate-300">
                                Diesen und alle folgenden
                            </label>
                        </div>

                        @if($editScope === 'following')
                            <p class="mt-2 text-xs text-violet-800">
                                Zu- und Absagen bleiben bei allen Terminen erhalten, deren Datum gleich bleibt.
                            </p>
                        @endif
                    </div>
                @endif

                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Titel
                    </label>

                    <input
                        type="text"
                        wire:model="title"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2"
                    >

                    @error('title')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        wire:model.live="allDay"
                        class="h-4 w-4 rounded border-slate-300"
                    >
                    Ganztägig
                </label>

                <div class="grid gap-4 sm:grid-cols-2">

                    <div>
                        <label class="mb-1 block text-sm font-medium">
                            Datum
                        </label>

                        <input
                            type="date"
                            wire:model.live="startDate"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2"
                        >

                        @error('startDate')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    @unless($allDay)
                        <div>
                            <label class="mb-1 block text-sm font-medium">
                                Beginn
                            </label>

                            <input
                                type="time"
                                wire:model="startTime"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2"
                            >

                            @error('startTime')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endunless

                    <div>
                        <label class="mb-1 block text-sm font-medium">
                            Enddatum <span class="font-normal text-slate-400">(optional)</span>
                        </label>

                        <input
                            type="date"
                            wire:model="endDate"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2"
                        >

                        @error('endDate')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    @unless($allDay)
                        <div>
                            <label class="mb-1 block text-sm font-medium">
                                Ende <span class="font-normal text-slate-400">(optional)</span>
                            </label>

                            <input
                                type="time"
                                wire:model="endTime"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2"
                            >

                            @error('endTime')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endunless

                </div>

                @if(! $editingEventID || ($editingSeriesID && $editScope === 'following'))
                    <div class="space-y-3 rounded-lg border border-slate-200 p-4">

                        <div>
                            <label class="mb-1 block text-sm font-medium">
                                Wiederholung
                            </label>

                            <select
                                wire:model.live="repeat"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2"
                            >
                                @foreach($repeatOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>

                            @error('repeat')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        @if($repeat !== 'none')

                            <div class="flex items-center gap-2 text-sm">
                                <span>Alle</span>

                                <input
                                    type="number"
                                    min="1"
                                    max="12"
                                    wire:model.live.debounce.400ms="repeatInterval"
                                    class="w-20 rounded-lg border border-slate-300 px-3 py-1.5"
                                >

                                <span>{{ $repeat === 'weekly' ? 'Wochen' : 'Monate' }}</span>
                            </div>

                            @error('repeatInterval')
                            <p class="text-xs text-red-600">{{ $message }}</p>
                            @enderror

                            @if($repeat === 'weekly')
                                <div>
                                    <div class="mb-1 text-sm font-medium">
                                        An
                                    </div>

                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach(\App\Models\ClubEventSeries::WEEKDAY_SHORT as $weekday => $label)
                                            <label
                                                wire:key="repeat-weekday-{{ $weekday }}"
                                                class="cursor-pointer rounded-lg border px-2.5 py-1 text-sm has-checked:border-slate-900 has-checked:bg-slate-900 has-checked:text-white border-slate-300 text-slate-700"
                                            >
                                                <input
                                                    type="checkbox"
                                                    wire:model.live="repeatWeekdays"
                                                    value="{{ $weekday }}"
                                                    class="sr-only"
                                                >
                                                {{ $label }}
                                            </label>
                                        @endforeach
                                    </div>

                                    @error('repeatWeekdays')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endif

                            <div class="space-y-2 text-sm">
                                <div class="font-medium">
                                    Endet
                                </div>

                                <label class="flex flex-wrap items-center gap-2">
                                    <input type="radio" wire:model.live="repeatEnd" value="until" class="h-4 w-4 border-slate-300">
                                    <span>am</span>

                                    <input
                                        type="date"
                                        wire:model.live="repeatUntil"
                                        @disabled($repeatEnd !== 'until')
                                        class="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-50"
                                    >
                                </label>

                                @error('repeatUntil')
                                <p class="text-xs text-red-600">{{ $message }}</p>
                                @enderror

                                <label class="flex flex-wrap items-center gap-2">
                                    <input type="radio" wire:model.live="repeatEnd" value="count" class="h-4 w-4 border-slate-300">
                                    <span>nach</span>

                                    <input
                                        type="number"
                                        min="2"
                                        max="{{ \App\Services\ClubEventSeriesService::MAX_OCCURRENCES }}"
                                        wire:model.live.debounce.400ms="repeatCount"
                                        @disabled($repeatEnd !== 'count')
                                        class="w-20 rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-50"
                                    >

                                    <span>Terminen</span>
                                </label>

                                @error('repeatCount')
                                <p class="text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            @if($seriesPreview)
                                <p @class([
                                    'rounded-lg px-3 py-2 text-xs',
                                    'bg-red-50 text-red-700' => $seriesPreview['tooMany'],
                                    'bg-slate-50 text-slate-600' => ! $seriesPreview['tooMany'],
                                ])>
                                    @if($seriesPreview['tooMany'])
                                        Mehr als {{ \App\Services\ClubEventSeriesService::MAX_OCCURRENCES }} Termine – bitte früheres Ende wählen.
                                    @else
                                        {{ ucfirst($seriesPreview['description']) }}:
                                        <strong>{{ $seriesPreview['count'] }} {{ $seriesPreview['count'] === 1 ? 'Termin' : 'Termine' }}</strong>,
                                        {{ $seriesPreview['first']->translatedFormat('D, d.m.Y') }}
                                        @if($seriesPreview['count'] > 1)
                                            bis {{ $seriesPreview['last']->translatedFormat('D, d.m.Y') }}
                                        @endif
                                    @endif
                                </p>
                            @endif

                        @endif

                    </div>
                @endif

                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Ort
                    </label>

                    <input
                        type="text"
                        wire:model="location"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2"
                    >

                    @error('location')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Beschreibung
                    </label>

                    <textarea
                        wire:model="description"
                        rows="3"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2"
                    ></textarea>

                    @error('description')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                @if($categories->isNotEmpty())
                    <div>
                        <label for="event-category" class="mb-1 block text-sm font-medium">
                            Kategorie
                        </label>

                        <select
                            id="event-category"
                            wire:model="category"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2"
                        >
                            <option value="auto">Automatisch nach Titel</option>
                            <option value="none">Keine</option>
                            @foreach($categories as $option)
                                <option value="{{ $option->categoryID }}">{{ $option->name }}</option>
                            @endforeach
                        </select>

                        <p class="mt-1 text-xs text-slate-500">
                            Wer diese Kategorie abgewählt hat, sieht den Termin nicht. Ohne Kategorie sehen ihn alle.
                        </p>

                        @error('category')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <label class="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        wire:model="rsvpEnabled"
                        class="h-4 w-4 rounded border-slate-300"
                    >
                    Mitglieder können im Mitgliederportal zu- oder absagen
                </label>

                @feature('homepage')
                    <label class="flex items-start gap-2 text-sm">
                        <input
                            type="checkbox"
                            wire:model.live="showOnHomepage"
                            class="mt-0.5 h-4 w-4 rounded border-slate-300"
                        >
                        <span>
                            Auf der Homepage zeigen (öffentlich)
                            @if($showOnHomepage && count($selectedMembers) > 0)
                                <span class="block text-xs text-amber-700">Erscheint nicht auf der Homepage, solange er nur für ausgewählte Mitglieder sichtbar ist.</span>
                            @endif
                        </span>
                    </label>
                @endfeature

                @if($isFederation)
                    <label class="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            wire:model="shareWithClubs"
                            class="h-4 w-4 rounded border-slate-300"
                        >
                        Für die Mitgliedsvereine freigeben (erscheint in deren Terminen)
                    </label>
                @endif

                <div x-data="{ search: '' }">
                    <div class="mb-1 flex items-center justify-between gap-2">
                        <label class="block text-sm font-medium">
                            Sichtbar für
                        </label>

                        <span class="text-xs text-slate-500">
                            {{ count($selectedMembers) === 0 ? 'alle Mitglieder' : count($selectedMembers).' ausgewählt' }}
                        </span>
                    </div>

                    <p class="mb-2 text-xs text-slate-500">
                        Keine Auswahl: Alle Mitglieder sehen den Termin. Sonst nur die ausgewählten.
                    </p>

                    <input
                        type="search"
                        x-model="search"
                        placeholder="Mitglied suchen …"
                        class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    >

                    <div class="max-h-60 overflow-y-auto rounded-lg border border-slate-200">
                        @forelse($members as $member)
                            <label
                                wire:key="event-member-{{ $member->memberID }}"
                                data-name="{{ mb_strtolower($member->surname.' '.$member->name) }}"
                                x-show="$el.dataset.name.includes(search.toLowerCase())"
                                class="flex items-center gap-3 border-b border-slate-100 px-4 py-2 last:border-b-0"
                            >
                                <input
                                    type="checkbox"
                                    wire:model.live="selectedMembers"
                                    value="{{ $member->memberID }}"
                                    class="h-4 w-4 rounded border-slate-300"
                                >

                                <span class="text-sm text-slate-700">
                                    {{ $member->surname }} {{ $member->name }}
                                </span>
                            </label>
                        @empty
                            <div class="px-4 py-5 text-center text-sm text-slate-500">
                                Keine aktiven Mitglieder vorhanden.
                            </div>
                        @endforelse
                    </div>

                    @error('selectedMembers.*')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="saveEvent"
                    class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="saveEvent">
                        @if($editingEventID)
                            {{ $editingSeriesID && $editScope === 'following' ? 'Serie ab diesem Termin speichern' : 'Änderungen speichern' }}
                        @else
                            {{ $repeat !== 'none' ? 'Serie anlegen' : 'Termin anlegen' }}
                        @endif
                    </span>

                    <span wire:loading wire:target="saveEvent">
                        Speichern …
                    </span>
                </button>

            </form>

        </section>

        <section class="h-fit rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="flex items-center justify-between gap-4 border-b border-slate-200 px-6 py-4">
                <h3 class="font-semibold">
                    {{ $showPast ? 'Vergangene Termine' : 'Anstehende Termine' }}
                </h3>

                <div class="flex items-center gap-4">
                    @if($canManageAttendance)
                        <a href="{{ route('events.attendance-statistics') }}" wire:navigate class="text-sm font-medium text-slate-500 hover:text-slate-800">
                            Anwesenheit
                        </a>
                    @endif

                    <button
                        type="button"
                        wire:click="$toggle('showPast')"
                        class="text-sm font-medium text-slate-500 hover:text-slate-800"
                    >
                        {{ $showPast ? 'Anstehende anzeigen' : 'Vergangene anzeigen' }}
                    </button>
                </div>
            </div>

            <div class="divide-y divide-slate-100">

                @forelse($events as $event)

                    <div wire:key="club-event-{{ $event->eventID }}" class="px-6 py-4">

                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2 font-medium text-slate-900">
                                    {{ $event->title }}

                                    @if($event->source)
                                        <span class="rounded-full bg-sky-50 px-2 py-0.5 text-xs font-medium text-sky-700">
                                            {{ $event->source->name }}
                                        </span>
                                    @endif

                                    @foreach($event->categories as $eventCategory)
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">
                                            {{ $eventCategory->name }}
                                        </span>
                                    @endforeach

                                    @if($event->series)
                                        <span
                                            class="whitespace-nowrap rounded-full bg-violet-50 px-2 py-0.5 text-xs font-medium text-violet-700"
                                            title="{{ ucfirst($event->series->describe()) }}"
                                        >
                                            ↻ Serie
                                        </span>
                                    @endif
                                </div>

                                <div class="mt-1 text-sm text-slate-500">
                                    {{ $event->formattedPeriod() }}
                                    @if($event->location)
                                        · {{ $event->location }}
                                    @endif
                                </div>

                                @if($event->description)
                                    <div class="mt-1 whitespace-pre-line text-sm text-slate-500">{{ $event->description }}</div>
                                @endif

                                @feature('homepage')
                                    @if(($event->isExternal() ? $event->source?->show_on_homepage : $event->show_on_homepage) && $event->members->isEmpty())
                                        <span class="mt-1 inline-block rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">auf der Homepage</span>
                                    @endif
                                @endfeature

                                @if($event->rsvp_enabled)
                                    <div class="mt-2 flex flex-wrap gap-3 text-xs">
                                        <span class="text-emerald-700">
                                            {{ $event->countResponses(\App\Enums\EventResponseStatus::Attending) }} Zusagen
                                        </span>
                                        <span class="text-red-700">
                                            {{ $event->countResponses(\App\Enums\EventResponseStatus::Declined) }} Absagen
                                        </span>
                                    </div>
                                @else
                                    <div class="mt-2 text-xs text-slate-400">
                                        Ohne Zu-/Absage
                                    </div>
                                @endif

                                @if($event->attendance_taken_at)
                                    <div class="mt-1 text-xs text-slate-600">
                                        Anwesend: {{ $event->present_count }} von {{ $event->attendances_count }}
                                    </div>
                                @endif

                                @if($event->members->isNotEmpty())
                                    <div
                                        class="mt-1 text-xs text-amber-700"
                                        title="{{ $event->members->sortBy('surname')->map(fn ($member) => $member->full_name)->join(', ') }}"
                                    >
                                        Nur sichtbar für {{ $event->members->count() }} {{ $event->members->count() === 1 ? 'Mitglied' : 'Mitglieder' }}
                                    </div>
                                @endif
                            </div>

                            <div class="flex shrink-0 items-center gap-3">

                                @if($canManageAttendance && \App\Services\EventAttendance::canRecord($event))
                                    <a
                                        href="{{ route('events.attendance', $event) }}"
                                        wire:navigate
                                        class="text-sm font-medium text-slate-600 hover:text-slate-900"
                                    >
                                        Anwesenheit
                                    </a>
                                @endif

                                @if($event->rsvp_enabled)
                                    <button
                                        type="button"
                                        wire:click="toggleResponses({{ $event->eventID }})"
                                        class="text-sm font-medium text-slate-600 hover:text-slate-900"
                                    >
                                        Rückmeldungen
                                    </button>
                                @endif

                                @unless($event->isExternal())
                                    <button
                                        type="button"
                                        wire:click="editEvent({{ $event->eventID }})"
                                        class="text-sm font-medium text-slate-600 hover:text-slate-900"
                                    >
                                        Bearbeiten
                                    </button>

                                    @if($event->isPartOfSeries())
                                        <div x-data="{ open: false }" class="relative">
                                            <button
                                                type="button"
                                                x-on:click="open = ! open"
                                                class="text-sm font-medium text-red-600 hover:text-red-800"
                                            >
                                                Löschen
                                            </button>

                                            <div
                                                x-show="open"
                                                x-cloak
                                                x-on:click.outside="open = false"
                                                class="absolute right-0 z-10 mt-2 w-56 rounded-lg border border-slate-200 bg-white p-1 shadow-lg"
                                            >
                                                <button
                                                    type="button"
                                                    wire:click="deleteEvent({{ $event->eventID }})"
                                                    wire:confirm="Diesen Termin samt allen Rückmeldungen wirklich löschen?"
                                                    class="block w-full rounded-md px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50"
                                                >
                                                    Nur diesen Termin
                                                </button>

                                                <button
                                                    type="button"
                                                    wire:click="deleteFollowingEvents({{ $event->eventID }})"
                                                    wire:confirm="Diesen und alle folgenden Termine der Serie samt Rückmeldungen wirklich löschen?"
                                                    class="block w-full rounded-md px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50"
                                                >
                                                    Diesen und alle folgenden
                                                </button>
                                            </div>
                                        </div>
                                    @else
                                        <button
                                            type="button"
                                            wire:click="deleteEvent({{ $event->eventID }})"
                                            wire:confirm="Termin samt allen Rückmeldungen wirklich löschen?"
                                            class="text-sm font-medium text-red-600 hover:text-red-800"
                                        >
                                            Löschen
                                        </button>
                                    @endif
                                @endunless

                            </div>

                        </div>

                        @if($responseOverview && $responseOverview['event']->is($event))
                            <div class="mt-4 grid gap-4 rounded-lg bg-slate-50 p-4 text-sm sm:grid-cols-2">

                                @foreach([
                                    'Zugesagt' => $responseOverview['attending']->map(fn ($response) => $response->member?->full_name),
                                    'Abgesagt' => $responseOverview['declined']->map(fn ($response) => $response->member?->full_name),                                ] as $label => $names)
                                    <div>
                                        <div class="font-medium text-slate-900">
                                            {{ $label }} ({{ $names->filter()->count() }})
                                        </div>

                                        <ul class="mt-1 space-y-0.5 text-slate-600">
                                            @forelse($names->filter() as $name)
                                                <li>{{ $name }}</li>
                                            @empty
                                                <li class="text-slate-400">–</li>
                                            @endforelse
                                        </ul>
                                    </div>
                                @endforeach

                            </div>
                        @endif

                    </div>

                @empty

                    <div class="px-6 py-8 text-center text-sm text-slate-500">
                        {{ $showPast ? 'Keine vergangenen Termine.' : 'Keine anstehenden Termine.' }}
                    </div>

                @endforelse

            </div>

            @if($hiddenEventsCount > 0)
                <div class="border-t border-slate-200 px-6 py-3 text-center">
                    <button
                        type="button"
                        wire:click="showMoreEvents"
                        class="text-sm font-medium text-slate-600 hover:text-slate-900"
                    >
                        Mehr anzeigen ({{ $hiddenEventsCount }} weitere)
                    </button>
                </div>
            @endif

        </section>

    </div>

    <section class="rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 px-6 py-4">
            <h3 class="font-semibold">
                Externe Kalender
            </h3>

            <p class="mt-1 text-sm text-slate-500">
                Termine aus iCal-Links (z. B. Verband, Gemeinde, Google Kalender) werden stündlich übernommen.
                Änderungen erfolgen im Ursprungskalender – Zu-/Absagen bleiben bei uns und werden nicht zurückgemeldet.
            </p>
        </div>

        <div class="grid gap-6 p-6 lg:grid-cols-2">

            <form wire:submit="saveSource" class="space-y-4">

                <div class="flex items-center justify-between">
                    <h4 class="text-sm font-semibold">
                        {{ $editingSourceID ? 'Kalender bearbeiten' : 'Kalender hinzufügen' }}
                    </h4>

                    @if($editingSourceID)
                        <button
                            type="button"
                            wire:click="cancelSourceEdit"
                            class="text-sm font-medium text-slate-500 hover:text-slate-800"
                        >
                            Abbrechen
                        </button>
                    @endif
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Beschriftung
                    </label>

                    <input
                        type="text"
                        wire:model="sourceName"
                        placeholder="z. B. Termine Landesverband"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2"
                    >

                    <p class="mt-1 text-xs text-slate-500">
                        Unter diesem Namen sehen die Mitglieder die Termine im Portal.
                    </p>

                    @error('sourceName')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium">
                        iCal-Link
                    </label>

                    <input
                        type="url"
                        wire:model="sourceUrl"
                        placeholder="https://… oder webcal://…"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2"
                    >

                    @error('sourceUrl')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        wire:model="sourceRsvpEnabled"
                        class="h-4 w-4 rounded border-slate-300"
                    >
                    Mitglieder können zu- oder absagen
                </label>

                <label class="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        wire:model="sourceActive"
                        class="h-4 w-4 rounded border-slate-300"
                    >
                    Aktiv (synchronisieren und im Portal anzeigen)
                </label>

                @feature('homepage')
                    <label class="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            wire:model="sourceShowOnHomepage"
                            class="h-4 w-4 rounded border-slate-300"
                        >
                        Termine dieses Kalenders auf der Homepage zeigen (öffentlich)
                    </label>
                @endfeature

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="saveSource"
                    class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="saveSource">
                        {{ $editingSourceID ? 'Änderungen speichern' : 'Kalender hinzufügen' }}
                    </span>

                    <span wire:loading wire:target="saveSource">
                        Synchronisiere …
                    </span>
                </button>

            </form>

            <div class="divide-y divide-slate-100 rounded-lg border border-slate-200">

                @forelse($sources as $source)

                    <div wire:key="event-source-{{ $source->sourceID }}" class="px-4 py-3">

                        <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">

                            <div class="min-w-0">
                                <div class="font-medium text-slate-900">
                                    {{ $source->name }}

                                    @unless($source->active)
                                        <span class="ml-1 text-xs font-normal text-slate-400">(inaktiv)</span>
                                    @endunless
                                </div>

                                <div class="mt-1 text-xs text-slate-500">
                                    {{ $source->events_count }} Termine
                                    · {{ $source->rsvp_enabled ? 'mit Zu-/Absage' : 'nur Anzeige' }}
                                    @if($source->show_on_homepage) · auf der Homepage @endif
                                    · {{ $source->last_synced_at ? 'zuletzt synchronisiert '.$source->last_synced_at->diffForHumans() : 'noch nie synchronisiert' }}
                                </div>

                                @if($source->last_sync_error)
                                    <div class="mt-1 text-xs text-red-600">
                                        {{ $source->last_sync_error }}
                                    </div>
                                @endif
                            </div>

                            <div class="flex shrink-0 items-center gap-3">
                                <button
                                    type="button"
                                    wire:click="syncSource({{ $source->sourceID }})"
                                    wire:loading.attr="disabled"
                                    wire:target="syncSource({{ $source->sourceID }})"
                                    class="text-sm font-medium text-slate-600 hover:text-slate-900 disabled:opacity-60"
                                >
                                    Jetzt synchronisieren
                                </button>

                                @if($source->federation_id === null)
                                <button
                                    type="button"
                                    wire:click="editSource({{ $source->sourceID }})"
                                    class="text-sm font-medium text-slate-600 hover:text-slate-900"
                                >
                                    Bearbeiten
                                </button>

                                <button
                                    type="button"
                                    wire:click="deleteSource({{ $source->sourceID }})"
                                    wire:confirm="Kalender entfernen? Alle übernommenen Termine samt Rückmeldungen werden gelöscht."
                                    class="text-sm font-medium text-red-600 hover:text-red-800"
                                >
                                    Löschen
                                </button>
                                @else
                                    <span class="text-xs text-slate-500">Verband: Austritt unter Einstellungen → Verbände</span>
                                @endif
                            </div>

                        </div>

                    </div>

                @empty

                    <div class="px-4 py-8 text-center text-sm text-slate-500">
                        Noch keine externen Kalender hinterlegt.
                    </div>

                @endforelse

            </div>

        </div>

    </section>

    <livewire:events.categories key="event-categories" />

</div>
