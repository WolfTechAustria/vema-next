{{-- Externe Kalender ins persönliche Kalender-Abo übernehmen (MyEvents). --}}
<div class="mt-5">
    <h4 class="text-sm font-semibold text-slate-900">
        Weitere Kalender ins Abo übernehmen
    </h4>

    <p class="mt-1 text-sm text-slate-500">
        Termine aus diesen Kalendern siehst du hier im Portal.
        In dein Kalender-Abo kommen sie nur, wenn du sie einschaltest.
    </p>

    <div class="mt-3 divide-y divide-slate-100">
        @foreach($sources as $source)
            @php($isSubscribed = in_array($source->sourceID, $subscribedSourceIDs, true))

            <div wire:key="event-source-{{ $source->sourceID }}" class="flex items-center justify-between gap-4 py-3">
                <span class="text-sm text-slate-700">
                    {{ $source->name }}
                </span>

                <button
                    type="button"
                    wire:click="toggleSourceSubscription({{ $source->sourceID }})"
                    aria-label="{{ $source->name }} ins Kalender-Abo übernehmen"
                    aria-pressed="{{ $isSubscribed ? 'true' : 'false' }}"
                    class="{{ $isSubscribed ? 'bg-emerald-600' : 'bg-slate-300' }} relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition"
                >
                    <span class="{{ $isSubscribed ? 'translate-x-6' : 'translate-x-1' }} inline-block h-4 w-4 transform rounded-full bg-white transition"></span>
                </button>
            </div>
        @endforeach
    </div>
</div>
