<div class="space-y-6">

    @include('partials.flash-messages')

    @if($categories->isNotEmpty())
        <!-- Auswahl -->
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="font-semibold text-slate-900">
                1. Was interessiert dich?
            </h3>

            <p class="mt-1 text-sm text-slate-500">
                Deine Auswahl gilt für dein Kalender-Abo. Du kannst sie jederzeit ändern,
                dein Handy übernimmt das beim nächsten Abgleich.
            </p>

            @if($sources->isNotEmpty())
                @include('livewire.member-portal.partials.calendar-sources')
            @endif

            <div class="mt-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h4 class="text-sm font-semibold text-slate-900">
                        Kategorien
                    </h4>

                    <div class="flex gap-3 text-sm font-medium text-slate-600">
                        <button type="button" wire:click="chooseAllCategories(true)" class="hover:text-slate-900">Alle</button>
                        <button type="button" wire:click="chooseAllCategories(false)" class="hover:text-slate-900">Keine</button>
                    </div>
                </div>

                <p class="mt-1 text-sm text-slate-500">
                    Abgewählte Kategorien verschwinden auch aus der Terminliste unten. Termine ohne
                    Kategorie, für dich persönlich freigegebene und zugesagte Termine siehst du immer.
                </p>

                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    @foreach($categories as $category)
                        <label
                            wire:key="event-category-{{ $category->categoryID }}-{{ in_array($category->categoryID, $hiddenCategoryIDs, true) ? 'off' : 'on' }}"
                            class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 px-3 py-2.5 hover:bg-slate-50"
                        >
                            <input
                                type="checkbox"
                                wire:click="toggleCategory({{ $category->categoryID }})"
                                @checked(! in_array($category->categoryID, $hiddenCategoryIDs, true))
                                class="mt-0.5 h-4 w-4 rounded border-slate-300"
                            >

                            <span class="min-w-0 text-sm">
                                <span class="block font-medium text-slate-900">{{ $category->name }}</span>
                                <span class="block text-xs text-slate-500">
                                    {{ $category->upcoming_count }} {{ $category->upcoming_count === 1 ? 'Termin' : 'Termine' }}@if($category->calendar_count < $category->upcoming_count), {{ $category->calendar_count === 0 ? 'noch nicht' : 'nur '.$category->calendar_count }} im Abo – Kalender oben einschalten @endif
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- Kalender-Abo -->
    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h3 class="font-semibold text-slate-900">
            {{ $categories->isNotEmpty() ? '2. Zum Kalender am Handy hinzufügen' : 'Kalender-Abo' }}
        </h3>

        <p class="mt-1 text-sm text-slate-500">
            Dieser Link kann in Google Kalender, Apple Kalender oder Outlook
            als Kalender-Abo hinzugefügt werden. Er enthält {{ $categories->isNotEmpty() ? 'die oben ausgewählten Termine' : 'alle Vereinstermine' }},
            für die du nicht abgesagt hast, und deine Dienste – es ist derselbe
            Link wie unter „Mein Dienstplan“.
        </p>

        <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:items-center">
            <input
                type="text"
                readonly
                value="{{ $icalUrl }}"
                onclick="this.select()"
                class="flex-1 rounded-md border-slate-300 bg-slate-50 text-sm"
            >

            <a
                href="{{ str_replace(['https://', 'http://'], 'webcal://', $icalUrl) }}"
                class="inline-flex items-center gap-2 rounded-md bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700"
            >
                Zum Kalender hinzufügen
            </a>

            <button
                type="button"
                wire:click="regenerateIcalLink"
                wire:confirm="Alten Link ungültig machen und einen neuen erzeugen?"
                class="whitespace-nowrap rounded-md border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
            >
                Link erneuern
            </button>
        </div>

        @if($categories->isEmpty() && $sources->isNotEmpty())
            @include('livewire.member-portal.partials.calendar-sources')
        @endif
    </section>

    <!-- Anstehende Termine -->
    <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-4">
            <h3 class="font-semibold text-slate-900">
                Anstehende Termine
            </h3>
        </div>

        @if($notChosenCount > 0 || $showHidden)
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50 px-6 py-2.5 text-sm text-slate-600">
                @if($showHidden)
                    <span>Alle Termine werden angezeigt.</span>
                    <button type="button" wire:click="$set('showHidden', false)" class="font-medium text-slate-700 hover:text-slate-900">Nur meine Auswahl</button>
                @else
                    <span>{{ $notChosenCount }} {{ $notChosenCount === 1 ? 'Termin' : 'Termine' }} ausgeblendet</span>
                    <button type="button" wire:click="$set('showHidden', true)" class="font-medium text-slate-700 hover:text-slate-900">Alle anzeigen</button>
                @endif
            </div>
        @endif

        @forelse ($events as $event)
            @php($response = $event->responseFor($member))

            <div
                wire:key="my-event-{{ $event->eventID }}"
                class="flex flex-col gap-3 border-b border-slate-100 px-6 py-4 last:border-b-0 sm:flex-row sm:items-start sm:justify-between"
            >
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2 font-medium text-slate-900">
                        {{ $event->title }}

                        @if($event->source)
                            <span class="rounded-full bg-sky-50 px-2 py-0.5 text-xs font-medium text-sky-700">
                                {{ $event->source->name }}
                            </span>
                        @endif
                    </div>

                    <div class="text-sm text-slate-500">
                        {{ $event->formattedPeriod() }}
                        @if($event->location)
                            · {{ $event->location }}
                        @endif
                    </div>

                    @if($event->description)
                        <div class="mt-1 whitespace-pre-line text-sm text-slate-500">{{ $event->description }}</div>
                    @endif

                    @if($response)
                        <div class="mt-2 text-xs font-medium {{ $response->status === \App\Enums\EventResponseStatus::Attending ? 'text-emerald-700' : 'text-red-700' }}">
                            {{ $response->status->label() }}
                        </div>
                    @endif
                </div>

                @if($event->rsvp_enabled)
                    <div class="flex shrink-0 gap-2">
                        <button
                            type="button"
                            wire:click="respond({{ $event->eventID }}, 'attending')"
                            @disabled($response?->status === \App\Enums\EventResponseStatus::Attending)
                            class="rounded-md bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-50"
                        >
                            Zusagen
                        </button>

                        <button
                            type="button"
                            wire:click="respond({{ $event->eventID }}, 'declined')"
                            @disabled($response?->status === \App\Enums\EventResponseStatus::Declined)
                            class="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                        >
                            Absagen
                        </button>
                    </div>
                @endif
            </div>
        @empty
            <p class="px-6 py-4 text-sm text-slate-500">
                Aktuell keine anstehenden Termine.
            </p>
        @endforelse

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

    @if($attendanceQuote['total'] > 0)
        <!-- Meine Anwesenheit -->
        <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-4 border-b border-slate-200 px-6 py-4">
                <h3 class="font-semibold text-slate-900">
                    Meine Anwesenheit {{ $attendanceYear }}
                </h3>

                <div class="text-sm text-slate-600">
                    {{ $attendanceQuote['present'] }} von {{ $attendanceQuote['total'] }}
                    <span class="ml-1 font-semibold text-slate-900">{{ $attendanceQuote['percent'] }} %</span>
                </div>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach($attendanceRecords as $record)
                    <div wire:key="my-attendance-{{ $record->attendanceID }}" class="flex items-center justify-between gap-4 px-6 py-3 text-sm">
                        <div class="min-w-0">
                            <div class="truncate font-medium text-slate-900">{{ $record->event->title }}</div>
                            <div class="text-xs text-slate-500">{{ $record->event->starts_at->format('d.m.Y') }}</div>
                        </div>

                        <span class="shrink-0 text-xs font-medium {{ $record->present ? 'text-emerald-700' : 'text-red-700' }}">
                            {{ $record->present ? 'Anwesend' : 'Nicht anwesend' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

</div>
