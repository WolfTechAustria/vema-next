@php
    $selectedCount = count($selectedEntries);
    $editable = (bool) $selectedYear->active;
    $references = app(\App\Services\MembershipFeePaymentReference::class);
    $emptyText = $referenceYear
        ? "Diese Zahlungsreferenz gehört zum Beitragsjahr {$referenceYear->year}. Wähle oben dieses Jahr aus."
        : 'Keine Beiträge gefunden.';
    $activeFilterCount = collect([$statusFilter !== 'all', $reminderFilter !== 'all', $emailFilter !== 'all'])->filter()->count();
    $allFilteredSelected = $entries->isNotEmpty()
        && $entries->pluck('entryID')->map(fn ($id) => (string) $id)->diff($selectedEntries)->isEmpty();
@endphp

{{-- Summen --}}
<div class="grid grid-cols-3 gap-2 sm:gap-4">
    @foreach(['open' => 'Offen', 'paid' => 'Bezahlt', 'exempt' => 'Befreit'] as $key => $label)
        <button
            type="button"
            wire:click="$set('statusFilter', '{{ $statusFilter === $key ? 'all' : $key }}')"
            @class([
                'rounded-xl border bg-white p-3 text-left shadow-sm transition sm:p-4',
                'border-slate-900 ring-1 ring-slate-900' => $statusFilter === $key,
                'border-slate-200 hover:bg-slate-50' => $statusFilter !== $key,
            ])
        >
            <span class="block text-xs text-slate-500 sm:text-sm">{{ $label }}</span>
            <span class="mt-1 block text-xl font-bold sm:text-2xl">{{ $totals[$key]['count'] }}</span>
            <span class="block truncate text-xs text-slate-500">{{ \App\Services\MembershipFeeYearStatus::money($totals[$key]['amount']) }}</span>
        </button>
    @endforeach
</div>

<section class="rounded-xl border border-slate-200 bg-white shadow-sm">

    {{-- Suche, Filter und Aktionsleiste: kleben beim Scrollen unter dem Seitenkopf --}}
    <div x-data="{ filters: false }" class="sticky top-16 z-20 rounded-t-xl border-b border-slate-200 bg-white/95 backdrop-blur">

        <div class="flex flex-wrap items-center gap-2 p-3 sm:p-4">
            <label for="fee-search" class="sr-only">Mitglied oder Zahlungsreferenz suchen</label>
            <input
                id="fee-search"
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Name oder Zahlungsreferenz …"
                class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm md:max-w-xs"
            >

            <button
                type="button"
                @click="filters = !filters"
                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 md:hidden"
                :aria-expanded="filters"
            >
                Filter @if($activeFilterCount > 0)<span class="ml-1 rounded-full bg-slate-900 px-1.5 text-xs text-white">{{ $activeFilterCount }}</span>@endif
            </button>

            <div :class="filters ? 'grid' : 'hidden'" class="w-full grid-cols-1 gap-2 sm:grid-cols-3 md:!flex md:w-auto md:flex-1 md:flex-wrap md:items-center">
                <select wire:model.live="statusFilter" aria-label="Status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="all">Alle Status</option>
                    <option value="open">Offen</option>
                    <option value="paid">Bezahlt</option>
                    <option value="exempt">Befreit</option>
                </select>

                <select wire:model.live="reminderFilter" aria-label="Versand" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="all">Versand: alle</option>
                    <option value="none">Ohne Vorschreibung</option>
                    <option value="due">Erinnerung fällig</option>
                    <option value="sent">Bereits erinnert</option>
                </select>

                <select wire:model.live="emailFilter" aria-label="E-Mail" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="all">E-Mail: alle</option>
                    <option value="with_email">Mit E-Mail</option>
                    <option value="without_email">Ohne E-Mail</option>
                </select>

                <button type="button" wire:click="exportExcel" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 md:hidden">Liste als Excel</button>
            </div>

            <button
                type="button"
                wire:click="exportExcel"
                class="hidden rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 md:ml-auto md:inline-flex"
            >
                Excel
            </button>
        </div>

        @if($selectedCount > 0)
            <div class="flex flex-wrap items-center gap-2 border-t border-slate-200 bg-slate-900 px-3 py-2 text-sm text-white sm:px-4" role="toolbar" aria-label="Aktionen für die Auswahl">
                <span class="mr-1 font-semibold">{{ $selectedCount }} ausgewählt</span>

                <div x-data="{ open: false }" class="relative">
                    <button type="button" @click="open = !open" class="rounded-lg bg-white/10 px-3 py-1.5 font-medium hover:bg-white/20">Vorschreibung ▾</button>
                    <div x-show="open" x-cloak @click.outside="open = false" class="absolute left-0 z-30 mt-1 w-48 overflow-hidden rounded-lg border border-slate-200 bg-white text-slate-700 shadow-lg">
                        <button type="button" wire:click="sendSelectedByEmail" @click="open = false" class="block w-full px-4 py-2 text-left hover:bg-slate-50">Per E-Mail senden</button>
                        <button type="button" wire:click="printSelectedForPost" wire:confirm="Briefe für die ausgewählten offenen Beiträge als PDF erstellen? Die Vorschreibungen gelten damit als per Post versendet." @click="open = false" class="block w-full px-4 py-2 text-left hover:bg-slate-50">Als PDF für Post</button>
                        <button type="button" wire:click="downloadSelected" @click="open = false" class="block w-full px-4 py-2 text-left hover:bg-slate-50">Als PDF ansehen</button>
                    </div>
                </div>

                <div x-data="{ open: false }" class="relative">
                    <button type="button" @click="open = !open" class="rounded-lg bg-white/10 px-3 py-1.5 font-medium hover:bg-white/20">Erinnerung ▾</button>
                    <div x-show="open" x-cloak @click.outside="open = false" class="absolute left-0 z-30 mt-1 w-48 overflow-hidden rounded-lg border border-slate-200 bg-white text-slate-700 shadow-lg">
                        <button type="button" wire:click="requestSelectedReminders" @click="open = false" class="block w-full px-4 py-2 text-left hover:bg-slate-50">Per E-Mail senden</button>
                        <button type="button" wire:click="downloadSelectedReminders" @click="open = false" class="block w-full px-4 py-2 text-left hover:bg-slate-50">Als PDF für Post</button>
                    </div>
                </div>

                @if($editable)
                    <button type="button" wire:click="markSelectedPaid" wire:confirm="Alle ausgewählten offenen Beiträge mit heutigem Datum als bezahlt markieren?" class="rounded-lg bg-emerald-600 px-3 py-1.5 font-medium hover:bg-emerald-500">✓ Als bezahlt</button>
                @endif

                <button type="button" wire:click="clearSelection" class="ml-auto rounded-lg px-2 py-1.5 text-slate-300 hover:text-white">Auswahl aufheben</button>
            </div>

        @endif

        @if($lastPaidEntryId)
            @php
                $lastPaid = $entries->firstWhere('entryID', $lastPaidEntryId)
                    ?? \App\Models\MembershipFeeEntry::with('member')->find($lastPaidEntryId);
            @endphp

            <div class="flex items-center gap-3 border-t border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-900 sm:px-4" role="status">
                <span class="min-w-0 flex-1 truncate">✓ {{ $lastPaid?->member?->full_name }} als bezahlt markiert</span>
                <button type="button" wire:click="undoMarkPaid" class="shrink-0 font-semibold underline underline-offset-2">Rückgängig</button>
                <button type="button" wire:click="$set('lastPaidEntryId', null)" class="shrink-0 text-emerald-700" aria-label="Hinweis schließen">✕</button>
            </div>
        @endif

        @if($selectedCount > 0)
            @error('selectedEntries')
                <p class="bg-red-50 px-4 py-2 text-sm text-red-700">{{ $message }}</p>
            @enderror
        @endif
    </div>

    {{-- Desktop: Tabelle --}}
    <div class="hidden overflow-x-auto md:block">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <th class="w-10 px-4 py-3">
                        <input
                            type="checkbox"
                            wire:click="toggleSelectAllFiltered"
                            @checked($allFilteredSelected)
                            @disabled($entries->isEmpty())
                            class="h-4 w-4 rounded border-slate-300"
                            aria-label="Alle angezeigten auswählen"
                            title="Alle angezeigten auswählen"
                        >
                    </th>
                    <th class="px-4 py-3">Mitglied</th>
                    <th class="px-4 py-3">Betrag</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Versand</th>
                    <th class="px-4 py-3"><span class="sr-only">PDF</span></th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                @forelse($entries as $entry)
                    <tr wire:key="entry-row-{{ $entry->entryID }}" @class(['hover:bg-slate-50', 'bg-slate-50' => in_array((string) $entry->entryID, $selectedEntries, true)])>
                        <td class="px-4 py-3">
                            <input type="checkbox" wire:model.live="selectedEntries" value="{{ $entry->entryID }}" class="h-4 w-4 rounded border-slate-300" aria-label="{{ $entry->member?->full_name }} auswählen">
                        </td>

                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-900">{{ $entry->member?->surname }} {{ $entry->member?->name }}</div>
                            <div class="whitespace-nowrap text-xs text-slate-500">
                                <span title="Zahlungsreferenz">{{ $references->for($entry) }}</span>{{ $entry->member?->emails->isEmpty() ? ' · ohne E-Mail' : '' }}
                            </div>
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex items-center gap-1">
                                <input
                                    type="text"
                                    value="{{ $entry->amount !== null ? number_format((float) $entry->amount, 2, ',', '') : '' }}"
                                    wire:change="updateAmount({{ $entry->entryID }}, $event.target.value)"
                                    @disabled(! $editable)
                                    aria-label="Betrag"
                                    class="w-24 rounded-lg border border-slate-300 px-2 py-1.5 text-right text-sm disabled:bg-slate-100 disabled:text-slate-500"
                                >
                                <span class="text-sm text-slate-500">€</span>
                            </div>
                        </td>

                        <td class="px-4 py-3">
                            @include('livewire.membership-fees.partials.entry-status', ['entry' => $entry, 'editable' => $editable, 'large' => false])
                        </td>

                        <td class="px-4 py-3">
                            @include('livewire.membership-fees.partials.entry-dispatch', ['entry' => $entry])
                        </td>

                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('membership-fees.prescription', $entry->entryID) }}" target="_blank" class="text-sm font-medium text-slate-600 hover:text-slate-900" title="Vorschreibung als PDF">PDF</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">{{ $emptyText }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Handy: Karten mit großem „Bezahlt“-Button --}}
    <div class="divide-y divide-slate-100 md:hidden">
        @forelse($entries as $entry)
            <div wire:key="entry-card-{{ $entry->entryID }}" class="p-4 {{ $entry->status === 'paid' ? 'bg-emerald-50/60' : '' }}">
                <div class="flex items-start gap-3">
                    <input type="checkbox" wire:model.live="selectedEntries" value="{{ $entry->entryID }}" class="mt-1 h-5 w-5 shrink-0 rounded border-slate-300" aria-label="{{ $entry->member?->full_name }} auswählen">

                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 truncate font-medium text-slate-900">{{ $entry->member?->surname }} {{ $entry->member?->name }}</div>
                            <div class="shrink-0 font-semibold text-slate-900">
                                {{ $entry->amount !== null ? number_format((float) $entry->amount, 2, ',', '.').' €' : '–' }}
                            </div>
                        </div>

                        <div class="text-xs text-slate-500" title="Zahlungsreferenz">{{ $references->for($entry) }}</div>

                        <div class="mt-1.5">
                            @include('livewire.membership-fees.partials.entry-dispatch', ['entry' => $entry])
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    @include('livewire.membership-fees.partials.entry-status', ['entry' => $entry, 'editable' => $editable, 'large' => true])
                </div>
            </div>
        @empty
            <p class="px-4 py-12 text-center text-sm text-slate-500">{{ $emptyText }}</p>
        @endforelse
    </div>
</section>
