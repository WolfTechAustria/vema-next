<div class="space-y-6">

    {{-- Kopf: Titel, Beitragsjahr, neues Jahr --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold tracking-tight">Mitgliedsbeiträge</h2>
            @include('partials.flash-messages')
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($years->isNotEmpty())
                <label for="fee-year" class="sr-only">Beitragsjahr</label>
                <select
                    id="fee-year"
                    wire:model.live="yearId"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium"
                >
                    @foreach($years as $year)
                        <option value="{{ $year->yearID }}">Beitragsjahr {{ $year->year }}</option>
                    @endforeach
                </select>
            @endif

            @if($selectedYear && ! $selectedYear->active)
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Abgeschlossen</span>
            @endif

            <button
                type="button"
                wire:click="$toggle('showCreateYear')"
                class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
            >
                + Neues Beitragsjahr
            </button>
        </div>
    </div>

    @if($showCreateYear)
        <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-4 py-4 sm:px-6">
                <h3 class="font-semibold text-slate-900">Neues Beitragsjahr</h3>
                <p class="mt-1 text-sm text-slate-500">Für alle aktiven Mitglieder wird ein offener Beitrag mit dem Standardbetrag angelegt.</p>
            </div>

            <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-6 md:grid-cols-4">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Jahr</label>
                    <input type="number" wire:model="newYear" class="w-full rounded-lg border border-slate-300 px-3 py-2" placeholder="{{ now()->year + 1 }}">
                    @error('newYear') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Bezeichnung</label>
                    <input type="text" wire:model="newYearName" class="w-full rounded-lg border border-slate-300 px-3 py-2" placeholder="Mitgliedsbeitrag {{ now()->year + 1 }}">
                    @error('newYearName') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Standardbetrag</label>
                    <input type="text" wire:model="newYearAmount" class="w-full rounded-lg border border-slate-300 px-3 py-2" placeholder="90,00">
                    @error('newYearAmount') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Fälligkeit</label>
                    <input type="date" wire:model="newYearDueDate" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @error('newYearDueDate') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-4 py-4 sm:px-6">
                <button type="button" wire:click="$set('showCreateYear', false)" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700">Abbrechen</button>
                <button type="button" wire:click="createYear" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Beitragsjahr anlegen</button>
            </div>
        </section>
    @endif

    @if(! $selectedYear)

        <div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-8 text-center text-sm text-slate-600">
            Noch kein Beitragsjahr angelegt. Lege über <strong>„+ Neues Beitragsjahr“</strong> das erste an –
            danach können Beiträge erfasst und Vorschreibungen versendet werden.
        </div>

    @else

        {{-- Statusleiste: am Handy eine wischbare Zeile, ab Tablet ein Raster --}}
        @php
            $nextKey = collect($yearStatus)->firstWhere('done', false)['key'] ?? null;
        @endphp

        <nav aria-label="Stand des Beitragsjahres" class="-mx-3 flex gap-2 overflow-x-auto px-3 pb-1 sm:mx-0 sm:grid sm:grid-cols-3 sm:overflow-visible sm:px-0 sm:pb-0 lg:grid-cols-5">
            @foreach($yearStatus as $index => $item)
                @php
                    $isNext = $item['key'] === $nextKey;
                    $action = match ($item['key']) {
                        'year', 'close' => "setTab('einstellungen')",
                        'payments' => 'showOpenEntries',
                        default => "setTab('versand')",
                    };
                @endphp

                <button
                    type="button"
                    wire:click="{{ $action }}"
                    @if($isNext) aria-current="step" @endif
                    @class([
                        'flex w-44 shrink-0 items-start gap-2 rounded-xl border px-3 py-2 text-left transition sm:w-auto sm:min-w-0 sm:gap-3 sm:py-3',
                        'border-slate-900 bg-slate-900 text-white shadow-sm' => $isNext,
                        'border-slate-200 bg-white hover:bg-slate-50' => ! $isNext && $item['done'],
                        'border-slate-200 bg-slate-50 text-slate-500 hover:bg-white' => ! $isNext && ! $item['done'],
                    ])
                >
                    <span @class([
                        'flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                        'bg-green-100 text-green-700' => $item['done'] && ! $isNext,
                        'bg-white text-slate-900' => $isNext,
                        'bg-slate-200 text-slate-600' => ! $item['done'] && ! $isNext,
                    ])>
                        {{ $item['done'] ? '✓' : $index + 1 }}
                    </span>

                    <span class="min-w-0">
                        <span class="block truncate text-sm font-semibold {{ $isNext ? 'text-white' : 'text-slate-900' }}">{{ $item['label'] }}</span>
                        <span class="block truncate text-xs {{ $isNext ? 'text-slate-300' : 'text-slate-500' }}" title="{{ $item['detail'] }}">{{ $item['detail'] }}</span>
                        @if($isNext)
                            <span class="mt-1 hidden text-xs font-medium text-amber-300 sm:block">Nächster Schritt →</span>
                        @endif
                    </span>
                </button>
            @endforeach
        </nav>

        {{-- Tabs --}}
        <div class="border-b border-slate-200">
            <nav class="-mb-px flex gap-1 overflow-x-auto" aria-label="Bereiche">
                @foreach(\App\Livewire\MembershipFees\Index::TABS as $key => $label)
                    <button
                        type="button"
                        wire:click="setTab('{{ $key }}')"
                        @class([
                            'whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium',
                            'border-slate-900 text-slate-900' => $tab === $key,
                            'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700' => $tab !== $key,
                        ])
                        @if($tab === $key) aria-current="page" @endif
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </nav>
        </div>

        @if($tab === 'beitraege')
            @include('livewire.membership-fees.partials.entries')
        @elseif($tab === 'versand')
            @include('livewire.membership-fees.partials.dispatch')
        @elseif($tab === 'zahlungsabgleich')
            <livewire:membership-fees.bank-import :key="'bank-import'" />
        @elseif($tab === 'auswertung')
            <livewire:membership-fees.reports :year-id="$yearId" :key="'reports-'.$yearId" />
        @else
            @include('livewire.membership-fees.partials.settings')
        @endif

    @endif

    @if($showResendDialog)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-semibold text-slate-900">Vorschreibung bereits versendet</h3>
                <p class="mt-2 text-sm text-slate-600">Für dieses Mitglied wurde bereits eine Beitragsvorschreibung versendet.</p>

                <div class="mt-6 flex flex-col gap-2">
                    <button type="button" wire:click="resendAsPrescription" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Trotzdem erneut senden</button>
                    <button type="button" wire:click="sendAsReminder" class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white">Als Erinnerung senden</button>
                    <button type="button" wire:click="$set('showResendDialog', false)" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700">Abbrechen</button>
                </div>
            </div>
        </div>
    @endif

    @if($bulkSend)
        @include('partials.bulk-send', ['heading' => ($bulkSend['type'] === 'reminder' ? 'Erinnerungen' : 'Vorschreibungen').' werden versendet'])
    @endif

    @if($showReminderConfirmDialog)
        @php
            $summary = $this->reminderSelectionSummary();
        @endphp

        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-semibold text-slate-900">Erinnerungen versenden?</h3>

                <div class="mt-4 space-y-2 text-sm text-slate-600">
                    <p><strong>{{ $summary['selected'] }}</strong> Beiträge wurden ausgewählt.</p>
                    <p><strong>{{ $summary['sendable'] }}</strong> Erinnerung(en) werden versendet.</p>
                    @if($summary['skipped'] > 0)
                        <p class="text-amber-700"><strong>{{ $summary['skipped'] }}</strong> werden übersprungen (keine E-Mail-Adresse oder noch keine Vorschreibung).</p>
                    @endif
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" wire:click="$set('showReminderConfirmDialog', false)" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700">Abbrechen</button>
                    <button type="button" wire:click="sendSelectedReminders" class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">Erinnerungen jetzt senden</button>
                </div>
            </div>
        </div>
    @endif

    <div
        wire:loading.flex
        wire:target="sendSelectedByEmail, sendSelectedReminders, resendAsPrescription, sendAsReminder, sendPendingPrescriptions, sendDueReminders, printPendingPrescriptions, printDueReminders, downloadSelected, downloadSelectedReminders, markSelectedPaid, exportExcel, saveReminderSettings, saveDefaultAmount, applyDefaultAmount, createYear, toggleYearActive"
        class="fixed inset-0 z-[9999] hidden items-center justify-center bg-slate-900/30 backdrop-blur-sm"
    >
        <div class="flex items-center gap-3 rounded-xl bg-white px-6 py-4 shadow-xl">
            <svg class="h-5 w-5 animate-spin text-slate-700" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
            <div>
                <div class="text-sm font-semibold text-slate-800">Bitte warten …</div>
                <div class="text-xs text-slate-500">Vorgang wird verarbeitet.</div>
            </div>
        </div>
    </div>

</div>
