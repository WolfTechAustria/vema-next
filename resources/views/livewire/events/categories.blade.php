<section x-data class="scroll-mt-20 rounded-xl border border-slate-200 bg-white shadow-sm">

    <div class="flex flex-col gap-3 border-b border-slate-200 px-6 py-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h3 class="text-lg font-semibold">
                Kategorien
            </h3>

            <p class="mt-1 text-sm text-slate-500">
                Mitglieder wählen damit aus, welche Termine sie in ihrer Liste und im Kalender-Abo sehen.
                VEMA ordnet Termine nach den Suchbegriffen im Titel zu, auch neue aus externen Kalendern.
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap gap-2">
            <button
                type="button"
                wire:click="create"
                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
            >
                + Kategorie
            </button>

            <button
                type="button"
                wire:click="suggest"
                wire:loading.attr="disabled"
                wire:target="suggest"
                class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white disabled:opacity-60"
            >
                Kategorien vorschlagen
            </button>
        </div>
    </div>

    <div class="space-y-6 p-6">

        @if(session('category-success'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('category-success') }}
            </div>
        @endif

        @if($nothingFound)
            <p class="rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-600">
                Keine weiteren Muster gefunden. Mit „+ Kategorie“ kannst du selbst eine anlegen.
            </p>
        @endif

        @if($suggestions !== [])
            <form wire:submit="acceptSuggestions" class="rounded-lg border border-sky-200 bg-sky-50/50 p-4">
                <h4 class="text-sm font-semibold text-slate-900">
                    Vorschläge aus deinen Terminen
                </h4>

                <p class="mt-1 text-xs text-slate-500">
                    Hake an, was du übernehmen willst. Die Namen sehen die Mitglieder, du kannst sie hier ändern. Gezählt sind auch Termine des letzten Jahres.
                </p>

                <div class="mt-3 divide-y divide-sky-100">
                    @foreach($suggestions as $index => $suggestion)
                        <div wire:key="suggestion-{{ md5(implode('|', $suggestion['keywords'])) }}" class="flex items-start gap-3 py-3">
                            <input
                                type="checkbox"
                                wire:model="selected"
                                value="{{ $index }}"
                                aria-label="{{ $suggestion['name'] }} übernehmen"
                                class="mt-2.5 h-4 w-4 rounded border-slate-300"
                            >

                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-3">
                                    <input
                                        type="text"
                                        wire:model="suggestions.{{ $index }}.name"
                                        aria-label="Name der Kategorie"
                                        maxlength="100"
                                        class="w-full max-w-md rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm"
                                    >

                                    <span class="shrink-0 text-xs text-slate-500">{{ $suggestion['count'] }} Termine</span>
                                </div>

                                @error('suggestions.'.$index.'.name')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror

                                @if(count($suggestion['titles']) > 3)
                                    <details class="mt-1 text-xs text-slate-500">
                                        <summary class="cursor-pointer hover:text-slate-800">
                                            z. B. {{ implode(' · ', array_slice($suggestion['titles'], 0, 3)) }} … alle zeigen
                                        </summary>

                                        <ul class="mt-1 list-disc space-y-0.5 pl-5">
                                            @foreach($suggestion['titles'] as $title)
                                                <li>{{ $title }}</li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @else
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ implode(' · ', $suggestion['titles']) }}
                                    </p>
                                @endif

                                @if($suggestion['exceptions'] !== [])
                                    <p class="mt-1 text-xs text-slate-500">
                                        Ausgenommen: {{ implode(', ', $suggestion['exceptions']) }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @error('selected')
                <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                @enderror

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">
                        Angehakte übernehmen
                    </button>

                    @if(count($suggestions) > 1)
                        <button
                            type="button"
                            wire:click="mergeSelected"
                            class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            Angehakte zusammenfassen
                        </button>
                    @endif

                    <button
                        type="button"
                        wire:click="discardSuggestions"
                        class="px-2 py-2 text-sm font-medium text-slate-500 hover:text-slate-800"
                    >
                        Verwerfen
                    </button>
                </div>
            </form>
        @endif

        @if($showForm)
            <form wire:submit="save" class="space-y-4 rounded-lg border border-slate-200 p-4">
                <h4 class="text-sm font-semibold">
                    {{ $editingCategoryID ? 'Kategorie bearbeiten' : 'Neue Kategorie' }}
                </h4>

                <div class="grid gap-4 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label for="category-name" class="mb-1 block text-sm font-medium">Name</label>
                        <input id="category-name" type="text" wire:model="name" maxlength="100" placeholder="z. B. Tiroler Meisterschaft" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="category-keywords" class="mb-1 block text-sm font-medium">
                            Suchbegriffe <span class="font-normal text-slate-400">(einer je Zeile)</span>
                        </label>
                        <textarea id="category-keywords" wire:model.live.debounce.400ms="keywords" rows="3" placeholder="Tiroler Meisterschaft&#10;TM" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                        @error('keywords') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        <p class="mt-1 text-xs text-slate-500">
                            Ein Termin passt, wenn alle Wörter einer Zeile im Titel vorkommen. Ohne Suchbegriffe wählst du die Kategorie nur bei eigenen Terminen aus.
                        </p>
                    </div>

                    <div>
                        <label for="category-exceptions" class="mb-1 block text-sm font-medium">
                            Ausnahmen <span class="font-normal text-slate-400">(eine je Zeile, optional)</span>
                        </label>
                        <textarea id="category-exceptions" wire:model.live.debounce.400ms="exceptions" rows="3" placeholder="*sitzung" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                        @error('exceptions') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        <p class="mt-1 text-xs text-slate-500">
                            Diese Termine gehören nicht dazu. Ein Stern findet das Wort auch am Ende: „*sitzung“ trifft „Jugendsportleitersitzung“.
                        </p>
                    </div>
                </div>

                @if($previewTitles !== null)
                    <div class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                        <strong>{{ $previewTitles->count() }} {{ $previewTitles->count() === 1 ? 'anstehender Termin passt' : 'anstehende Termine passen' }}</strong>@if($previewTitles->isNotEmpty()): {{ $previewTitles->unique()->take(8)->implode(' · ') }}{{ $previewTitles->unique()->count() > 8 ? ' …' : '' }}@endif

                        @if($exceptedTitles->isNotEmpty())
                            <div class="mt-1">
                                <strong>{{ $exceptedTitles->count() }} ausgenommen</strong>: {{ $exceptedTitles->unique()->take(8)->implode(' · ') }}{{ $exceptedTitles->unique()->count() > 8 ? ' …' : '' }}
                            </div>
                        @endif
                    </div>
                @endif

                <div class="flex items-center gap-3">
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Speichern</button>
                    <button type="button" wire:click="cancel" class="text-sm font-medium text-slate-500 hover:text-slate-800">Abbrechen</button>
                </div>
            </form>
        @endif

        <div class="divide-y divide-slate-100 rounded-lg border border-slate-200">
            @forelse($categories as $category)
                <div wire:key="category-{{ $category->categoryID }}" class="px-4 py-3">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <div class="font-medium text-slate-900">{{ $category->name }}</div>
                        <div class="mt-1 text-xs text-slate-500">
                            {{ $category->events_count }} {{ $category->events_count === 1 ? 'anstehender Termin' : 'anstehende Termine' }}
                            @if($category->keywords !== [])
                                · Suchbegriffe: {{ implode(', ', $category->keywords) }}
                            @endif
                            @if($category->exceptions)
                                · Ausnahmen: {{ implode(', ', $category->exceptions) }}
                            @endif
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-3">
                        @if($category->events_count > 0)
                            <button
                                type="button"
                                wire:click="toggleEvents({{ $category->categoryID }})"
                                aria-expanded="{{ $openCategoryID === $category->categoryID ? 'true' : 'false' }}"
                                class="text-sm font-medium text-slate-600 hover:text-slate-900"
                            >
                                {{ $openCategoryID === $category->categoryID ? 'Zuklappen' : 'Termine zeigen' }}
                            </button>
                        @endif

                        <button type="button" wire:click="edit({{ $category->categoryID }})" class="text-sm font-medium text-slate-600 hover:text-slate-900">Bearbeiten</button>
                        <button
                            type="button"
                            wire:click="delete({{ $category->categoryID }})"
                            wire:confirm="Kategorie löschen? Die Termine bleiben erhalten und sind wieder für alle Mitglieder sichtbar."
                            class="text-sm font-medium text-red-600 hover:text-red-800"
                        >
                            Löschen
                        </button>
                    </div>
                </div>

                @if($openCategoryID === $category->categoryID)
                    <ul class="mt-3 divide-y divide-slate-100 rounded-lg bg-slate-50 px-3 text-sm">
                        @foreach($openEvents as $event)
                            @php($otherCategories = $event->categories->where('categoryID', '!=', $category->categoryID)->pluck('name'))

                            <li wire:key="category-event-{{ $category->categoryID }}-{{ $event->eventID }}" class="flex items-start justify-between gap-3 py-2">
                                <div class="min-w-0">
                                    <span class="text-slate-500">{{ $event->starts_at->format('d.m.Y') }}</span>
                                    {{ $event->title }}
                                    @if($otherCategories->isNotEmpty())
                                        <span class="block text-xs text-slate-500">auch in {{ $otherCategories->implode(', ') }}</span>
                                    @endif
                                </div>

                                @if($event->category_mode === \App\Models\ClubEvent::CATEGORY_AUTO)
                                    <button
                                        type="button"
                                        wire:click="addException({{ $category->categoryID }}, {{ $event->eventID }})"
                                        x-on:click="$nextTick(() => $root.scrollIntoView({ behavior: 'smooth' }))"
                                        class="shrink-0 text-xs font-medium text-slate-500 hover:text-slate-900"
                                    >
                                        Gehört nicht dazu
                                    </button>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
                </div>
            @empty
                <div class="px-4 py-8 text-center text-sm text-slate-500">
                    Noch keine Kategorien. „Kategorien vorschlagen“ sucht in den Termintiteln nach Mustern.
                </div>
            @endforelse
        </div>

        @if($categories->isNotEmpty() && $uncategorizedCount > 0)
            <p class="text-xs text-slate-500">
                {{ $uncategorizedCount }} {{ $uncategorizedCount === 1 ? 'anstehender Termin hat' : 'anstehende Termine haben' }} keine Kategorie und {{ $uncategorizedCount === 1 ? 'ist' : 'sind' }} für alle Mitglieder sichtbar.
            </p>
        @endif

    </div>

</section>
