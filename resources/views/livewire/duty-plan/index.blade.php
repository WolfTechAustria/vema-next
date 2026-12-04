{{--
    Wichtig: @include darf nicht VOR diesem einzigen äußeren <div> stehen.
    Livewire braucht pro Komponente ein stabiles Root-Element — stünde hier
    ein Geschwister-Element vor diesem <div>, würde bei einer erfolgreichen
    Aktion (z. B. neuer Dienstplan, automatische Einteilung) plötzlich dieses
    Geschwister-Element zum Root-Element, was Livewires DOM-Abgleich
    verwirrt und dazu führt, dass der Rest der Seite nach der Aktion leer
    bleibt, bis man neu lädt.
--}}
<div class="space-y-6">

    @include('partials.flash-messages')

    @php
        $plans = \App\Models\DutyPlan::orderByDesc('date_from')->get();
        $awaitingSwaps = \App\Models\DutySwapRequest::query()->where('status', \App\Enums\DutySwapStatus::AwaitingApproval)->count();
        $linkClass = 'rounded-lg text-center border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50';
    @endphp

    {{-- Kopf --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">

        <div>
            <h2 class="text-2xl font-bold tracking-tight">Dienstplan</h2>
            <p class="mt-1 text-sm text-slate-500">
                Dienste planen, Helfer einteilen und Verfügbarkeiten berücksichtigen.
            </p>
        </div>

        <div class="grid grid-cols-2 gap-2 sm:flex">
            <a href="{{ route('duty-plan.volunteers', array_filter(['plan' => $planId])) }}" wire:navigate class="{{ $linkClass }}">
                Helfer verwalten
            </a>
            <a href="{{ route('duty-plan.absences') }}" wire:navigate class="{{ $linkClass }}">
                Abwesenheiten
            </a>
            <a href="{{ route('duty-plan.swaps') }}" wire:navigate class="{{ $linkClass }}">
                Diensttausch
                @if($awaitingSwaps > 0)
                    <span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">{{ $awaitingSwaps }}</span>
                @endif
            </a>
        </div>

    </div>


    {{-- Planauswahl --}}
    @if($plans->isNotEmpty() && ! $showWizard)
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <select
                wire:change="selectPlan($event.target.value)"
                aria-label="Dienstplan auswählen"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 font-medium sm:w-auto sm:min-w-80"
            >
                @foreach($plans as $plan)
                    <option value="{{ $plan->planID }}" @selected($plan->planID === $planId)>
                        {{ $plan->name }} ({{ $plan->date_from->format('d.m.Y') }} – {{ $plan->date_to->format('d.m.Y') }})
                    </option>
                @endforeach
            </select>

            <button type="button" wire:click="openWizard"
                    class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                + Neuer Dienstplan
            </button>
        </div>
    @endif


    @if($showWizard)

        <livewire:duty-plan.setup-wizard key="setup-wizard" />

    @elseif(! $planId)

        <section class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <h3 class="font-semibold text-slate-900">Noch kein Dienstplan</h3>
            <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                Der Assistent führt dich in fünf Schritten zum fertigen Plan: Zeitraum festlegen, Dienste anlegen,
                Helfer auswählen, Termine erzeugen und automatisch einteilen.
            </p>
            <button type="button" wire:click="openWizard"
                    class="mt-5 rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                Ersten Dienstplan anlegen
            </button>
        </section>

    @else

        {{-- Statusleiste --}}
        @php
            $status = $this->setupStatus;
            $nextKey = collect($status)->firstWhere('done', false)['key'] ?? null;
        @endphp

        <nav aria-label="Einrichtungsstand" class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5">
            @foreach($status as $index => $item)
                @php
                    $isNext = $item['key'] === $nextKey;
                    $itemClass = 'flex min-w-0 items-start gap-3 rounded-xl border px-3 py-3 text-left transition '
                        .($isNext
                            ? 'border-slate-900 bg-slate-900 text-white shadow-sm'
                            : ($item['done'] ? 'border-slate-200 bg-white hover:bg-slate-50' : 'border-slate-200 bg-slate-50 text-slate-500 hover:bg-white'));
                @endphp

                @if($item['key'] === 'volunteers')
                    <a href="{{ route('duty-plan.volunteers', ['plan' => $planId]) }}" wire:navigate class="{{ $itemClass }}" @if($isNext) aria-current="step" @endif>
                @else
                    <button type="button" wire:click="setTab('{{ in_array($item['key'], ['period', 'roles'], true) ? 'einstellungen' : 'einteilung' }}')" class="{{ $itemClass }}" @if($isNext) aria-current="step" @endif>
                @endif

                    <span @class([
                        'flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                        'bg-green-100 text-green-700' => $item['done'] && ! $isNext,
                        'bg-white text-slate-900' => $isNext,
                        'bg-slate-200 text-slate-600' => ! $item['done'] && ! $isNext,
                    ])>
                        {{ $item['done'] ? '✓' : $index + 1 }}
                    </span>

                    <span class="min-w-0">
                        <span class="block truncate text-sm font-semibold {{ $isNext ? 'text-white' : 'text-slate-900' }}" title="{{ $item['label'] }}">{{ $item['label'] }}</span>
                        <span class="block truncate text-xs {{ $isNext ? 'text-slate-300' : 'text-slate-500' }}">{{ $item['detail'] }}</span>
                        @if($isNext)
                            <span class="mt-1 block text-xs font-medium text-amber-300">Nächster Schritt →</span>
                        @endif
                    </span>

                @if($item['key'] === 'volunteers')
                    </a>
                @else
                    </button>
                @endif
            @endforeach
        </nav>


        {{-- Tabs --}}
        <div class="border-b border-slate-200">
            <nav class="-mb-px flex gap-1 overflow-x-auto" aria-label="Bereiche">
                @foreach(['einteilung' => 'Einteilung', 'helfer' => 'Helfer-Übersicht', 'einstellungen' => 'Einstellungen'] as $key => $label)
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


        {{-- ===================== Einteilung ===================== --}}
        @if($tab === 'einteilung')

            {{-- Aktionen --}}
            <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center sm:gap-3">

                <button
                    type="button"
                    wire:click="generateEvents"
                    wire:loading.attr="disabled"
                    wire:target="generateEvents"
                    class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="generateEvents">Termine erzeugen</span>
                    <span wire:loading wire:target="generateEvents">Termine werden erzeugt ...</span>
                </button>

                <button
                    type="button"
                    wire:click="startAutoAssign"
                    wire:loading.attr="disabled"
                    wire:target="startAutoAssign,autoAssign"
                    class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="startAutoAssign,autoAssign">Automatisch einteilen</span>
                    <span wire:loading wire:target="startAutoAssign,autoAssign">Einteilung läuft ...</span>
                </button>

                <details class="relative sm:ml-auto">
                    <summary class="cursor-pointer list-none rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-center text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Export ▾
                    </summary>

                    <div class="mt-2 grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-lg sm:absolute sm:right-0 sm:z-20 sm:w-80">
                        <div>
                            <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-slate-400">Wochentag</label>
                            <select wire:model="exportWeekday" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                <option value="all">Alle Wochentage</option>
                                @for($weekday = 1; $weekday <= 7; $weekday++)
                                    <option value="{{ $weekday }}">{{ $this->weekdayName($weekday) }}</option>
                                @endfor
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-slate-400">Dienstbezeichnung</label>
                            <select wire:model="exportRole" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                <option value="all">Alle Dienstbezeichnungen</option>
                                @foreach($this->exportableRoles as $role)
                                    <option value="{{ $role->roleID }}">{{ $role->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <p class="text-xs text-slate-500">
                            Exportiert wird der ganze Zeitraum {{ \Carbon\Carbon::parse($dateFrom)->format('d.m.Y') }} – {{ \Carbon\Carbon::parse($dateTo)->format('d.m.Y') }}.
                        </p>

                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" wire:click="exportExcel" wire:loading.attr="disabled" wire:target="exportExcel"
                                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                Excel
                            </button>
                            <button type="button" wire:click="exportPdf" wire:loading.attr="disabled" wire:target="exportPdf"
                                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                PDF
                            </button>
                        </div>
                    </div>
                </details>

            </div>


            {{-- Auswahl bei bereits eingeteiltem Zeitraum --}}
            @if($showAssignChoice)
                <section class="rounded-xl border border-amber-200 bg-amber-50 p-4 shadow-sm sm:p-6">

                    <h3 class="font-semibold text-slate-900">Der Zeitraum ist bereits eingeteilt</h3>
                    <p class="mt-1 text-sm text-slate-600">Wie soll die automatische Einteilung vorgehen?</p>

                    <div class="mt-4 grid gap-4 lg:grid-cols-2">

                        <div class="rounded-lg border border-slate-200 bg-white p-4">
                            <div class="font-medium text-slate-900">Ab Datum anpassen (empfohlen)</div>

                            <p class="mt-1 text-sm text-slate-500">
                                Dienste vor diesem Tag bleiben unverändert. Danach werden nur Ausfälle ersetzt,
                                freie Plätze besetzt und so wenige Dienste wie nötig verschoben, damit die Verteilung fair bleibt.
                                Betroffene Helfer bekommen eine E-Mail.
                            </p>

                            <label class="mb-1 mt-3 block text-sm font-medium text-slate-700">Anpassen ab</label>

                            <input wire:model="reassignFrom" type="date" min="{{ $dateFrom }}" max="{{ $dateTo }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 sm:w-auto">

                            @error('reassignFrom')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror

                            <div class="mt-3">
                                <button type="button" wire:click="partialAutoAssign" wire:loading.attr="disabled" wire:target="partialAutoAssign"
                                        class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50">
                                    <span wire:loading.remove wire:target="partialAutoAssign">Ab Datum anpassen</span>
                                    <span wire:loading wire:target="partialAutoAssign">Anpassung läuft ...</span>
                                </button>
                            </div>
                        </div>

                        <div class="rounded-lg border border-slate-200 bg-white p-4">
                            <div class="font-medium text-slate-900">Komplett neu einteilen</div>

                            <p class="mt-1 text-sm text-slate-500">
                                Alle Einteilungen im gewählten Zeitraum werden gelöscht und neu vergeben – auch bereits
                                vergangene Dienste. Es werden keine E-Mails verschickt.
                            </p>

                            <div class="mt-3 flex flex-wrap gap-2">
                                <button type="button" wire:click="autoAssign"
                                        wire:confirm="Alle Einteilungen im ausgewählten Zeitraum werden gelöscht und neu erstellt. Fortfahren?"
                                        class="rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50">
                                    Komplett neu einteilen
                                </button>

                                <button type="button" wire:click="cancelAssignChoice"
                                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                    Abbrechen
                                </button>
                            </div>
                        </div>

                    </div>

                </section>
            @endif


            {{-- Änderungen der letzten Anpassung --}}
            @if($reassignChanges !== [])
                <details class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:px-6">
                    <summary class="cursor-pointer text-sm font-medium text-slate-900">
                        {{ count($reassignChanges) }} Änderungen der letzten Anpassung anzeigen
                    </summary>

                    <ul class="mt-3 divide-y divide-slate-100 text-sm">
                        @foreach($reassignChanges as $change)
                            <li class="py-2">
                                <span class="font-medium">{{ \Carbon\Carbon::parse($change['date'])->format('d.m.Y') }}</span>
                                · {{ $change['duty_name'] }}:
                                @if($change['removed'])
                                    <span class="text-red-700 line-through">{{ $change['removed'] }}</span>
                                @endif
                                @if($change['removed'] && $change['added'])
                                    →
                                @endif
                                @if($change['added'])
                                    <span class="text-emerald-700">{{ $change['added'] }}</span>
                                    @unless($change['removed'])
                                        <span class="text-slate-500">(neu eingeteilt)</span>
                                    @endunless
                                @else
                                    <span class="text-slate-500">(ausgetragen)</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif


            {{-- Diensttermine --}}
            @php
                $monthStart = $this->monthStart();
                $events = $this->events;
                $allHelpers = $volunteers->map(fn ($v) => ['key' => 'member:'.$v->memberID, 'name' => $v->member->surname.' '.$v->member->name])
                    ->concat($externalVolunteers->map(fn ($v) => ['key' => 'external:'.$v->externalContactID, 'name' => $v->externalContact->surname.' '.$v->externalContact->name.' (extern)']));
            @endphp

            <section class="rounded-xl border border-slate-200 bg-white shadow-sm">

                {{-- Navigation & Filter --}}
                <div class="flex flex-col gap-3 border-b border-slate-200 px-4 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between">

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" wire:click="shiftMonth(-1)" @disabled(! $this->canShiftMonth(-1))
                                aria-label="Vorheriger Monat"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm hover:bg-slate-50 disabled:opacity-40">
                            ←
                        </button>

                        <h3 class="min-w-32 text-center font-semibold text-slate-900 sm:min-w-40">
                            {{ $monthStart->locale('de')->translatedFormat('F Y') }}
                        </h3>

                        <button type="button" wire:click="shiftMonth(1)" @disabled(! $this->canShiftMonth(1))
                                aria-label="Nächster Monat"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm hover:bg-slate-50 disabled:opacity-40">
                            →
                        </button>

                        <div class="inline-flex rounded-lg border border-slate-300 p-0.5 sm:ml-2" role="group" aria-label="Ansicht">
                            @foreach(['liste' => 'Liste', 'kalender' => 'Kalender'] as $key => $label)
                                <button type="button" wire:click="setDisplay('{{ $key }}')"
                                        @class([
                                            'rounded-md px-3 py-1.5 text-sm font-medium',
                                            'bg-slate-900 text-white' => $display === $key,
                                            'text-slate-600 hover:bg-slate-50' => $display !== $key,
                                        ])
                                        aria-pressed="{{ $display === $key ? 'true' : 'false' }}">
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center">
                        <select wire:model.live="filterRole" aria-label="Dienstbezeichnung filtern"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="all">Alle Dienste</option>
                            @foreach($this->exportableRoles as $role)
                                <option value="{{ $role->roleID }}">{{ $role->name }}</option>
                            @endforeach
                        </select>

                        <select wire:model.live="filterHelper" aria-label="Helfer filtern"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Alle Helfer</option>
                            @foreach($allHelpers as $helper)
                                <option value="{{ $helper['key'] }}">{{ $helper['name'] }}</option>
                            @endforeach
                        </select>

                        <label class="col-span-2 flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" wire:model.live="onlyOpen" class="rounded border-slate-300">
                            Nur offene Plätze
                        </label>
                    </div>

                </div>


                @if($display === 'kalender')

                    {{-- Kalender --}}
                    <div class="p-2 sm:p-4">
                        <div class="grid grid-cols-7 gap-px overflow-hidden rounded-lg border border-slate-200 bg-slate-200 text-xs">
                            @foreach(['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'] as $dayName)
                                <div class="bg-slate-50 px-1 py-1.5 text-center font-semibold text-slate-500">{{ $dayName }}</div>
                            @endforeach

                            @foreach($this->calendarWeeks() as $week)
                                @foreach($week as $day)
                                    @php
                                        $dateKey = $day['date']->toDateString();
                                        $dayHoliday = $day['inMonth'] ? $this->holidayName($day['date']) : null;
                                        $hasOpen = $day['events']->contains(fn ($e) => $e->assignments_count < $e->required_helpers);
                                    @endphp

                                    <button
                                        type="button"
                                        wire:key="day-{{ $dateKey }}"
                                        @if($day['events']->isNotEmpty()) wire:click="editDate('{{ $dateKey }}')" @else disabled @endif
                                        @class([
                                            'min-h-16 bg-white p-1 text-left align-top sm:min-h-24 sm:p-1.5',
                                            'opacity-40' => ! $day['inMonth'] || ! $day['inPlan'],
                                            'ring-2 ring-inset ring-slate-900' => $editingDate === $dateKey,
                                            'hover:bg-slate-50' => $day['events']->isNotEmpty(),
                                        ])
                                    >
                                        <div class="flex items-center justify-between gap-1">
                                            <span @class([
                                                'font-semibold',
                                                'rounded-full bg-slate-900 px-1.5 text-white' => $day['date']->isToday(),
                                                'text-slate-700' => ! $day['date']->isToday(),
                                            ])>{{ $day['date']->day }}</span>

                                            @if($hasOpen)
                                                <span class="h-2 w-2 rounded-full bg-red-500" title="Offene Plätze"></span>
                                            @endif
                                        </div>

                                        @if($dayHoliday)
                                            <div class="truncate text-[10px] text-red-600">{{ $dayHoliday }}</div>
                                        @endif

                                        <div class="mt-0.5 hidden space-y-0.5 sm:block">
                                            @foreach($day['events'] as $dayEvent)
                                                <div class="truncate">
                                                    <span class="font-medium text-slate-800">{{ $dayEvent->duty_name }}:</span>
                                                    @forelse($dayEvent->assignments as $dayAssignment)
                                                        <span class="text-slate-600">{{ $dayAssignment->member?->name ?? $dayAssignment->externalContact?->name }}{{ $loop->last ? '' : ',' }}</span>
                                                    @empty
                                                    @endforelse
                                                    @if($dayEvent->assignments_count < $dayEvent->required_helpers)
                                                        <span class="text-red-600">offen</span>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>

                                        @if($day['events']->isNotEmpty())
                                            <div class="mt-0.5 text-[10px] text-slate-500 sm:hidden">{{ $day['events']->count() }} Dienste</div>
                                        @endif
                                    </button>
                                @endforeach
                            @endforeach
                        </div>
                    </div>

                    {{-- Tag bearbeiten --}}
                    @if($editingDate)
                        @php $dayEvents = $events->filter(fn ($e) => $e->duty_date->toDateString() === $editingDate); @endphp

                        <div class="border-t border-slate-200 p-4 sm:p-6">
                            <div class="mb-4 flex items-center justify-between">
                                <h4 class="font-semibold text-slate-900">
                                    {{ \Carbon\Carbon::parse($editingDate)->locale('de')->translatedFormat('l, d.m.Y') }}
                                </h4>
                                <button type="button" wire:click="editDate(null)" class="text-sm text-slate-500 hover:text-slate-700">Schließen</button>
                            </div>

                            <div class="grid gap-4 lg:grid-cols-2">
                                @foreach($dayEvents as $event)
                                    <div wire:key="day-edit-{{ $event->eventID }}" class="rounded-lg border border-slate-200 p-3">
                                        <div class="mb-2 font-medium text-slate-900">
                                            {{ $event->duty_name }}
                                            @if($event->start_time)
                                                <span class="text-sm font-normal text-slate-500">· {{ substr($event->start_time, 0, 5) }}–{{ substr($event->end_time ?? '', 0, 5) }} Uhr</span>
                                            @endif
                                        </div>
                                        @include('livewire.duty-plan.partials.slot-select', ['event' => $event])
                                        @if($warning = $this->eventGroupWarning($event))
                                            <p class="mt-2 text-xs font-medium text-red-700">⚠ {{ $warning }}</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                @else

                    {{-- Liste nach Wochen --}}
                    @forelse($events->groupBy(fn ($e) => $e->duty_date->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->toDateString()) as $weekStart => $weekEvents)
                        @php $weekStartDate = \Carbon\Carbon::parse($weekStart); @endphp

                        <div wire:key="week-{{ $weekStart }}">
                            <div class="sticky top-0 z-10 border-b border-slate-100 bg-slate-50 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-slate-500 sm:px-6">
                                KW {{ $weekStartDate->isoWeek() }} · {{ $weekStartDate->format('d.m.') }} – {{ $weekStartDate->copy()->addDays(6)->format('d.m.') }}
                            </div>

                            <ul class="divide-y divide-slate-100">
                                @foreach($weekEvents as $event)
                                    @php
                                        $isComplete = $event->assignments_count >= $event->required_helpers;
                                        $openSlots = max(0, $event->required_helpers - $event->assignments_count);
                                    @endphp

                                    <li wire:key="event-row-{{ $event->eventID }}" class="px-4 py-3 sm:px-6">
                                        <div class="flex flex-col gap-2 md:flex-row md:items-center md:gap-4">

                                            <div class="w-32 shrink-0">
                                                <div class="font-medium text-slate-900">{{ $event->duty_date->locale('de')->translatedFormat('D, d.m.') }}</div>
                                                @if($holiday = $this->holidayName($event->duty_date))
                                                    <span class="rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-red-700">{{ $holiday }}</span>
                                                @endif
                                            </div>

                                            <div class="w-44 shrink-0">
                                                <div class="font-medium text-slate-900">{{ $event->duty_name }}</div>
                                                @if($event->start_time)
                                                    <div class="text-xs text-slate-500">{{ substr($event->start_time, 0, 5) }}–{{ substr($event->end_time ?? '', 0, 5) }} Uhr</div>
                                                @endif
                                                <div class="mt-1 flex flex-wrap gap-1">
                                                    @if($event->role?->requiredGroup)
                                                        <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">≥{{ $event->role->required_group_min }} aus {{ $event->role->requiredGroup->name }}</span>
                                                    @endif
                                                    @if($event->role?->requiredSkill)
                                                        <span class="rounded-full bg-sky-50 px-2 py-0.5 text-xs font-medium text-sky-700">{{ $event->role->requiredSkill->name }}</span>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="flex min-w-0 flex-1 flex-wrap gap-1.5">
                                                @foreach($event->assignments->sortBy('slot_no') as $assignment)
                                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-sm text-slate-800">
                                                        {{ $assignment->member?->full_name ?? $assignment->externalContact?->full_name }}
                                                        @if($assignment->externalContactID)
                                                            <span class="text-xs text-slate-400">extern</span>
                                                        @endif
                                                    </span>
                                                @endforeach
                                                @for($open = 0; $open < $openSlots; $open++)
                                                    <span class="rounded-full border border-dashed border-red-300 bg-red-50 px-2.5 py-1 text-sm text-red-700">offen</span>
                                                @endfor
                                            </div>

                                            <div class="flex shrink-0 items-center gap-2 md:justify-end">
                                                @if($warning = $this->eventGroupWarning($event))
                                                    <span class="rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-red-700" title="{{ $warning }}">⚠ Gruppe</span>
                                                @endif
                                                <button type="button" wire:click="editEvent({{ $event->eventID }})"
                                                        @class([
                                                            'rounded-lg border px-3 py-1.5 text-sm font-medium',
                                                            'border-slate-900 bg-slate-900 text-white' => $editingEventId === $event->eventID,
                                                            'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' => $editingEventId !== $event->eventID,
                                                        ])>
                                                    {{ $editingEventId === $event->eventID ? 'Fertig' : 'Bearbeiten' }}
                                                </button>
                                            </div>
                                        </div>

                                        @if($editingEventId === $event->eventID)
                                            <div class="mt-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
                                                @include('livewire.duty-plan.partials.slot-select', ['event' => $event])
                                                @if($warning)
                                                    <p class="mt-2 text-xs font-medium text-red-700">⚠ {{ $warning }}</p>
                                                @endif
                                            </div>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @empty
                        <p class="px-6 py-12 text-center text-sm text-slate-500">
                            @if($onlyOpen || $filterRole !== 'all' || $filterHelper !== '')
                                Keine Termine für diese Filter in {{ $monthStart->locale('de')->translatedFormat('F Y') }}.
                            @elseif(collect($this->setupStatus)->firstWhere('key', 'events')['done'] ?? false)
                                In {{ $monthStart->locale('de')->translatedFormat('F Y') }} gibt es keine Diensttermine.
                            @else
                                Für diesen Plan wurden noch keine Diensttermine angelegt – klicke auf „Termine erzeugen“.
                            @endif
                        </p>
                    @endforelse

                @endif

            </section>

        @endif


        {{-- ===================== Helfer-Übersicht ===================== --}}
        @if($tab === 'helfer')
            <livewire:duty-plan.helper-overview :plan-id="$planId" :date-from="$dateFrom" :date-to="$dateTo" :key="'helper-overview-'.$planId" />
        @endif


        {{-- ===================== Einstellungen ===================== --}}
        @if($tab === 'einstellungen')

            <section class="rounded-xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-200 px-4 py-4 sm:px-6">
                    <h3 class="font-semibold text-slate-900">Plan und Zeitraum</h3>
                </div>

                <div class="grid grid-cols-2 gap-4 p-4 sm:gap-6 sm:p-6 md:grid-cols-3">

                    <div class="col-span-2 md:col-span-1">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Name</label>
                        <input type="text" wire:model="planName" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @error('planName') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Von</label>
                        <input type="date" wire:model.live="dateFrom" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Bis</label>
                        <input type="date" wire:model.live="dateTo" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @error('dateTo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <label class="col-span-2 flex items-center gap-3 md:col-span-3">
                        <input type="checkbox" wire:model="excludeHolidays" class="rounded border-slate-300">
                        <span class="text-sm font-medium text-slate-700">Österreichische Feiertage auslassen</span>
                    </label>

                    <div class="col-span-2 md:col-span-3">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Hinweis im PDF</label>
                        <input type="text" wire:model="pdfNote"
                               placeholder="z. B. bei Verhinderung bitte selbstständig Ersatz suchen - Dienstbeginn: 17:30 Uhr"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        <p class="mt-1 text-xs text-slate-500">Erscheint unter dem Titel des PDF-Exports.</p>
                        @error('pdfNote') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="col-span-2 flex justify-end md:col-span-3">
                        <button type="button" wire:click="savePlan"
                                class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                            Speichern
                        </button>
                    </div>

                </div>

            </section>

            <livewire:duty-plan.roles-editor :plan-id="$planId" :key="'roles-editor-'.$planId" />

            <section class="rounded-xl border border-red-200 bg-white p-4 shadow-sm sm:p-6">
                <h3 class="font-semibold text-slate-900">Plan duplizieren oder löschen</h3>
                <p class="mt-1 text-sm text-slate-500">
                    Duplizieren übernimmt Dienstbezeichnungen und Helferliste, aber keine Termine und Einteilungen.
                    Löschen entfernt den Plan mit allen Terminen und Einteilungen.
                </p>

                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="button" wire:click="duplicatePlan"
                            class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Duplizieren
                    </button>

                    <button type="button" wire:click="deletePlan"
                            wire:confirm="Diesen Dienstplan wirklich löschen? Alle Termine und Einteilungen dieses Plans werden entfernt."
                            class="rounded-lg border border-red-200 bg-white px-4 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50">
                        Löschen
                    </button>
                </div>
            </section>

        @endif

    @endif

</div>
