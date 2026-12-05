{{-- Status eines Beitrags mit „✓ Bezahlt“ und kleinem Menü; $large für die Handy-Karten. --}}
@if($entry->isPending())
    <span class="inline-flex rounded-full bg-sky-100 px-2.5 py-1 text-xs font-medium text-sky-800" title="Teil eines Lastschrift-Laufs, der noch bestätigt werden muss">Im Einzug</span>
@elseif($entry->status === 'open')
    <div class="flex items-center gap-2">
        @if($editable)
            <button
                type="button"
                wire:click="markPaid({{ $entry->entryID }})"
                @class([
                    'whitespace-nowrap rounded-lg bg-emerald-600 font-semibold text-white hover:bg-emerald-700 active:bg-emerald-700',
                    'flex-1 px-4 py-3 text-base' => $large,
                    'px-3 py-1.5 text-sm' => ! $large,
                ])
            >
                ✓ Bezahlt
            </button>

            <div x-data="{ open: false }" class="relative">
                <button type="button" @click="open = !open" aria-label="Weitere Aktionen" @class([
                    'rounded-lg border border-slate-300 bg-white font-medium text-slate-600 hover:bg-slate-50',
                    'px-3 py-3 text-sm' => $large,
                    'px-2 py-1.5 text-sm' => ! $large,
                ])>⋯</button>
                <div x-show="open" x-cloak @click.outside="open = false" class="absolute right-0 z-30 mt-1 w-44 overflow-hidden rounded-lg border border-slate-200 bg-white text-sm shadow-lg">
                    <button type="button" wire:click="updateStatus({{ $entry->entryID }}, 'exempt')" wire:confirm="{{ $entry->member?->full_name }} vom Beitrag befreien?" @click="open = false" class="block w-full px-4 py-2 text-left hover:bg-slate-50">Befreien</button>
                    <a href="{{ route('membership-fees.prescription', $entry->entryID) }}" target="_blank" class="block px-4 py-2 hover:bg-slate-50">Vorschreibung PDF</a>
                </div>
            </div>
        @else
            <span class="text-sm font-medium text-amber-700">Offen</span>
        @endif
    </div>
@else
    <div class="flex items-center gap-2">
        @if($entry->status === 'paid')
            <span class="text-sm font-medium text-emerald-700">
                ✓ Bezahlt {{ $entry->paid_at?->format('d.m.Y') }}
                @if($entry->payment_method === 'sepa')<span class="font-normal text-slate-500">· Lastschrift</span>@endif
            </span>
        @else
            <span class="text-sm font-medium text-slate-500">Befreit</span>
        @endif

        @if($editable)
            <button
                type="button"
                wire:click="updateStatus({{ $entry->entryID }}, 'open')"
                wire:confirm="Beitrag von {{ $entry->member?->full_name }} wieder auf offen setzen?"
                class="ml-auto text-xs font-medium text-slate-500 underline-offset-2 hover:text-slate-800 hover:underline"
            >
                zurück auf offen
            </button>
        @endif
    </div>
@endif
