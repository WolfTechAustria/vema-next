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

    {{-- Kopf --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">

        <div>
            <h2 class="text-2xl font-bold tracking-tight">
                Dienstplan
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Dienste planen, Helfer einteilen und Verfügbarkeiten berücksichtigen.
            </p>
        </div>

        <div class="grid grid-cols-2 gap-2 sm:flex">

            <a
                href="{{ route('duty-plan.volunteers') }}"
                wire:navigate
                class="rounded-lg text-center border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
            >
                Helfer verwalten
            </a>

            <a
                href="{{ route('duty-plan.absences') }}"
                wire:navigate
                class="rounded-lg text-center border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
            >
                Abwesenheiten
            </a>

            @php
                $awaitingSwaps = \App\Models\DutySwapRequest::query()->where('status', \App\Enums\DutySwapStatus::AwaitingApproval)->count();
            @endphp
            <a
                href="{{ route('duty-plan.swaps') }}"
                wire:navigate
                class="rounded-lg text-center border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
            >
                Diensttausch
                @if($awaitingSwaps > 0)
                    <span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">{{ $awaitingSwaps }}</span>
                @endif
            </a>

        </div>

    </div>


    {{-- Dienstplan Auswahl --}}
    <section class="rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col gap-4 p-4 sm:p-6 lg:flex-row lg:items-end">

            <div class="flex-1">

                <label class="mb-1 block text-sm font-medium text-slate-700">
                    Dienstplan
                </label>

                <select
                    wire:change="selectPlan($event.target.value)"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5"
                >

                    @foreach(
                        \App\Models\DutyPlan::orderByDesc('date_from')->get()
                        as $plan
                    )

                        <option
                            value="{{ $plan->planID }}"
                            @selected($plan->planID === $planId)
                        >
                            {{ $plan->name }}

                            ({{ $plan->date_from->format('d.m.Y') }}
                            –
                            {{ $plan->date_to->format('d.m.Y') }})
                        </option>

                    @endforeach

                </select>

            </div>


            <button
                type="button"
                wire:click="$set('showCreatePlan', true)"
                class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white"
            >
                + Neuer Dienstplan
            </button>


            <div class="grid grid-cols-3 gap-2 sm:flex sm:flex-wrap">

                <button
                    type="button"
                    wire:click="savePlan"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    Speichern
                </button>

                <button
                    type="button"
                    wire:click="duplicatePlan"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    Duplizieren
                </button>

                <button
                    type="button"
                    wire:click="deletePlan"
                    wire:confirm="Diesen Dienstplan wirklich löschen? Alle Termine und Einteilungen dieses Plans werden entfernt."
                    class="rounded-lg border border-red-200 bg-white px-4 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50"
                >
                    Löschen
                </button>

            </div>

        </div>

    </section>


    {{-- Neuer Dienstplan --}}
    @if($showCreatePlan)

        <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">

            <h3 class="mb-5 font-semibold">
                Neuen Dienstplan erstellen
            </h3>

            <div class="grid gap-4 md:grid-cols-3">

                <div>

                    <label class="mb-1 block text-sm font-medium">
                        Name
                    </label>

                    <input
                        wire:model="planName"
                        type="text"
                        placeholder="z. B. Saison 2027"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2"
                    >

                </div>


                <div>

                    <label class="mb-1 block text-sm font-medium">
                        Von
                    </label>

                    <input
                        wire:model="dateFrom"
                        type="date"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2"
                    >

                </div>


                <div>

                    <label class="mb-1 block text-sm font-medium">
                        Bis
                    </label>

                    <input
                        wire:model="dateTo"
                        type="date"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2"
                    >

                </div>

            </div>

            @if($planId)
                <label class="mt-4 flex items-center gap-3">
                    <input
                        type="checkbox"
                        wire:model="copyFromCurrentPlan"
                        class="rounded border-slate-300"
                    >

                    <span class="text-sm font-medium text-slate-700">
                        Dienstbezeichnungen (und Helferliste) vom aktuell ausgewählten Dienstplan übernehmen
                    </span>
                </label>
            @endif


            <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">

                <button
                    type="button"
                    wire:click="$set('showCreatePlan', false)"
                    class="rounded-lg border border-slate-300 px-4 py-2"
                >
                    Abbrechen
                </button>

                <button
                    type="button"
                    wire:click="createPlan"
                    class="rounded-lg bg-slate-900 px-4 py-2 font-semibold text-white"
                >
                    Dienstplan erstellen
                </button>

            </div>

        </section>

    @endif


    {{-- Zeitraum --}}
    <section class="rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 px-4 py-4 sm:px-6">

            <h3 class="font-semibold text-slate-900">
                Zeitraum
            </h3>

        </div>

        <div class="grid grid-cols-2 gap-4 p-4 sm:gap-6 sm:p-6 md:grid-cols-3">

            <div>

                <label class="mb-1 block text-sm font-medium text-slate-700">
                    Von
                </label>

                <input
                    type="date"
                    wire:model.live="dateFrom"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2"
                >

            </div>


            <div>

                <label class="mb-1 block text-sm font-medium text-slate-700">
                    Bis
                </label>

                <input
                    type="date"
                    wire:model.live="dateTo"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2"
                >

            </div>


            <div class="col-span-2 flex items-end md:col-span-1">

                <label class="flex items-center gap-3 pb-2">

                    <input
                        type="checkbox"
                        wire:model="excludeHolidays"
                        class="rounded border-slate-300"
                    >

                    <span class="text-sm font-medium text-slate-700">
                        Österreichische Feiertage auslassen
                    </span>

                </label>

            </div>


            <div class="col-span-2 md:col-span-3">

                <label class="mb-1 block text-sm font-medium text-slate-700">
                    Hinweis im PDF
                </label>

                <input
                    type="text"
                    wire:model="pdfNote"
                    placeholder="z. B. bei Verhinderung bitte selbstständig Ersatz suchen - Dienstbeginn: 17:30 Uhr"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2"
                >

                <p class="mt-1 text-xs text-slate-500">
                    Erscheint unter dem Titel des PDF-Exports und wird mit „Speichern“ übernommen.
                </p>

                @error('pdfNote')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror

            </div>

        </div>

    </section>


    {{-- Dienstbezeichnungen --}}
    @if($planId)
        <livewire:duty-plan.roles-editor :plan-id="$planId" :key="'roles-editor-'.$planId" />
    @endif


    {{-- Aktionen --}}
    <div class="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap sm:gap-3">

        <button
            type="button"
            wire:click="generateEvents"
            wire:loading.attr="disabled"
            wire:target="generateEvents"
            class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
        >

            <span wire:loading.remove wire:target="generateEvents">
                Termine erzeugen
            </span>

            <span wire:loading wire:target="generateEvents">
                Termine werden erzeugt ...
            </span>

        </button>


        <button
            type="button"
            wire:click="startAutoAssign"
            wire:loading.attr="disabled"
            wire:target="startAutoAssign,autoAssign"
            class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
        >

            <span wire:loading.remove wire:target="startAutoAssign,autoAssign">
                Automatisch einteilen
            </span>

            <span wire:loading wire:target="startAutoAssign,autoAssign">
                Einteilung läuft ...
            </span>

        </button>

    </div>


    {{-- Auswahl bei bereits eingeteiltem Zeitraum --}}
    @if($showAssignChoice)
        <section class="rounded-xl border border-amber-200 bg-amber-50 p-4 shadow-sm sm:p-6">

            <h3 class="font-semibold text-slate-900">
                Der Zeitraum ist bereits eingeteilt
            </h3>

            <p class="mt-1 text-sm text-slate-600">
                Wie soll die automatische Einteilung vorgehen?
            </p>

            <div class="mt-4 grid gap-4 lg:grid-cols-2">

                <div class="rounded-lg border border-slate-200 bg-white p-4">
                    <div class="font-medium text-slate-900">Ab Datum anpassen (empfohlen)</div>

                    <p class="mt-1 text-sm text-slate-500">
                        Dienste vor diesem Tag bleiben unverändert. Danach werden nur Ausfälle ersetzt,
                        freie Plätze besetzt und so wenige Dienste wie nötig verschoben, damit die Verteilung fair bleibt.
                        Betroffene Helfer bekommen eine E-Mail.
                    </p>

                    <label class="mt-3 mb-1 block text-sm font-medium text-slate-700">
                        Anpassen ab
                    </label>

                    <input
                        wire:model="reassignFrom"
                        type="date"
                        min="{{ $dateFrom }}"
                        max="{{ $dateTo }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 sm:w-auto"
                    >

                    @error('reassignFrom')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    <div class="mt-3">
                        <button
                            type="button"
                            wire:click="partialAutoAssign"
                            wire:loading.attr="disabled"
                            wire:target="partialAutoAssign"
                            class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                        >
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
                        <button
                            type="button"
                            wire:click="autoAssign"
                            wire:confirm="Alle Einteilungen im ausgewählten Zeitraum werden gelöscht und neu erstellt. Fortfahren?"
                            class="rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50"
                        >
                            Komplett neu einteilen
                        </button>

                        <button
                            type="button"
                            wire:click="cancelAssignChoice"
                            class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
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
    <section class="rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex items-center justify-between border-b border-slate-200 px-4 py-4 sm:px-6">

            <div>

                <h3 class="font-semibold text-slate-900">
                    Diensttermine
                </h3>

                <p class="mt-1 text-sm text-slate-500">
                    {{ $this->events->count() }} Termine im ausgewählten Zeitraum.
                </p>

            </div>

        </div>


        {{-- Export --}}
        <div class="grid grid-cols-2 gap-3 p-4 sm:flex sm:flex-wrap sm:items-end sm:p-6">

            <div>

                <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-slate-400">
                    Export
                </label>

                <select
                    wire:model="exportWeekday"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm"
                >

                    <option value="all">
                        Alle Wochentage
                    </option>

                    @for($weekday = 1; $weekday <= 7; $weekday++)

                        <option value="{{ $weekday }}">
                            {{ $this->weekdayName($weekday) }}
                        </option>

                    @endfor

                </select>

            </div>

            <div>

                <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-slate-400">
                    Dienstbezeichnung
                </label>

                <select
                    wire:model="exportRole"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm"
                >

                    <option value="all">
                        Alle Dienstbezeichnungen
                    </option>

                    @foreach($this->exportableRoles as $role)
                        <option value="{{ $role->roleID }}">
                            {{ $role->name }}
                        </option>
                    @endforeach

                </select>

            </div>


            <button
                type="button"
                wire:click="exportExcel"
                wire:loading.attr="disabled"
                wire:target="exportExcel"
                class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
            >
                Excel exportieren
            </button>


            <button
                type="button"
                wire:click="exportPdf"
                wire:loading.attr="disabled"
                wire:target="exportPdf"
                class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
            >
                PDF exportieren
            </button>

        </div>


        {{-- Tabelle --}}
        <div class="overflow-x-auto">

            <table class="block min-w-full md:table md:divide-y md:divide-slate-200">

                <thead class="hidden bg-slate-50 md:table-header-group">

                <tr>

                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Datum
                    </th>

                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Dienst
                    </th>

                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Helfer
                    </th>

                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Status
                    </th>

                </tr>

                </thead>


                <tbody class="block divide-y divide-slate-100 md:table-row-group">

                @forelse($this->events as $event)

                    <tr wire:key="event-row-{{ $event->eventID }}" class="flex flex-wrap items-start gap-3 p-4 hover:bg-slate-50 md:table-row md:p-0">

                        {{-- Datum --}}
                        <td class="order-1 flex min-w-0 flex-1 flex-wrap items-baseline gap-x-2 md:order-none md:table-cell md:whitespace-nowrap md:px-6 md:py-4">

                            <div class="font-medium text-slate-900">
                                {{ $event->duty_date->format('d.m.Y') }}
                            </div>

                            <div class="text-sm text-slate-500">
                                {{ $event->duty_date
                                    ->locale('de')
                                    ->translatedFormat('l') }}
                            </div>

                            @if($holiday = $this->holidayName($event->duty_date))

                                <div class="w-full md:mt-1 md:w-auto">

                                    <span class="rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-red-700">
                                        {{ $holiday }}
                                    </span>

                                </div>

                            @endif

                        </td>


                        {{-- Dienst --}}
                        <td class="order-3 w-full md:order-none md:w-auto md:table-cell md:px-6 md:py-4">

                            <div class="font-medium text-slate-900">
                                {{ $event->duty_name }}
                            </div>

                            <div class="text-sm text-slate-500">
                                {{ $event->required_helpers }}
                                Helfer benötigt

                                @if($event->start_time)
                                    · {{ substr($event->start_time, 0, 5) }}–{{ substr($event->end_time ?? '', 0, 5) }} Uhr
                                @endif
                            </div>

                            <div class="mt-1 flex flex-wrap gap-1">
                                @if($event->role?->requiredGroup)
                                    <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">
                                        ≥{{ $event->role->required_group_min }} aus {{ $event->role->requiredGroup->name }}
                                    </span>
                                @endif

                                @if($event->role?->requiredSkill)
                                    <span class="rounded-full bg-sky-50 px-2 py-0.5 text-xs font-medium text-sky-700">
                                        Fähigkeit: {{ $event->role->requiredSkill->name }}
                                    </span>
                                @endif
                            </div>

                        </td>


                        {{-- Helfer --}}
                        <td class="order-4 w-full md:order-none md:w-auto md:table-cell md:px-6 md:py-4">

                            <div class="space-y-2">

                                @for($slot = 1; $slot <= $event->required_helpers; $slot++)

                                    @php
                                        $assignment = $event->assignments
                                            ->firstWhere('slot_no', $slot);

                                        $selectedVolunteerKey = null;

                                        if ($assignment?->memberID) {

                                            $selectedVolunteerKey =
                                                'member:' . $assignment->memberID;

                                        } elseif ($assignment?->externalContactID) {

                                            $selectedVolunteerKey =
                                                'external:' . $assignment->externalContactID;

                                        }

                                        $weekday =
                                            $event->duty_date->isoWeekday();

                                        $requiredSkillID = $event->role?->requiredSkillID;
                                    @endphp


                                    <div class="flex items-center gap-2">

                                        <div class="w-14 shrink-0 text-xs font-medium text-slate-400 md:w-16">
                                            Helfer {{ $slot }}
                                        </div>


                                        <select
                                            wire:key="assignment-{{ $event->eventID }}-{{ $slot }}"
                                            wire:change="updateAssignment(
                                                {{ $event->eventID }},
                                                {{ $slot }},
                                                $event.target.value || null
                                            )"
                                            class="w-full min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-base md:w-auto md:min-w-60 md:flex-none md:py-2 md:text-sm"
                                        >

                                            <option value="">
                                                Nicht besetzt
                                            </option>


                                            {{-- Vereinsmitglieder --}}
                                            <optgroup label="Mitglieder">

                                                @foreach($volunteers as $volunteer)

                                                    @php
                                                        $available =
                                                            $volunteer->isAvailableOnWeekday($weekday)
                                                            && $this->memberAvailableForEvent(
                                                                $volunteer->memberID,
                                                                $event->duty_date
                                                            )
                                                            && (
                                                                !$requiredSkillID
                                                                || $volunteer->member->skills->contains('skillID', $requiredSkillID)
                                                            );

                                                        $volunteerKey =
                                                            'member:' . $volunteer->memberID;
                                                    @endphp


                                                    @if($available)

                                                        <option
                                                            value="{{ $volunteerKey }}"
                                                            @selected(
                                                                $selectedVolunteerKey === $volunteerKey
                                                            )
                                                        >
                                                            {{ $volunteer->member->surname }}
                                                            {{ $volunteer->member->name }}
                                                        </option>

                                                    @endif

                                                @endforeach

                                            </optgroup>


                                            {{-- Externe Helfer --}}
                                            <optgroup label="Externe Helfer">

                                                @foreach($externalVolunteers as $volunteer)

                                                    @php
                                                        $available =
                                                            $volunteer->isAvailableOnWeekday($weekday)
                                                            && (
                                                                !$requiredSkillID
                                                                || $volunteer->externalContact->skills->contains('skillID', $requiredSkillID)
                                                            );

                                                        $volunteerKey =
                                                            'external:' . $volunteer->externalContactID;
                                                    @endphp


                                                    @if($available)

                                                        <option
                                                            value="{{ $volunteerKey }}"
                                                            @selected(
                                                                $selectedVolunteerKey === $volunteerKey
                                                            )
                                                        >
                                                            {{ $volunteer->externalContact->surname }}
                                                            {{ $volunteer->externalContact->name }}

                                                            @if($volunteer->externalContact->organization)
                                                                – {{ $volunteer->externalContact->organization }}
                                                            @endif
                                                        </option>

                                                    @endif

                                                @endforeach

                                            </optgroup>

                                        </select>

                                    </div>

                                @endfor

                            </div>

                        </td>


                        {{-- Status --}}
                        <td class="order-2 flex flex-col items-end gap-1 md:order-none md:table-cell md:whitespace-nowrap md:px-6 md:py-4 md:text-right">

                            @if(
                                $event->assignments->count()
                                >= $event->required_helpers
                            )

                                <span class="rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">
                                    Vollständig
                                </span>

                            @elseif($event->assignments->count() > 0)

                                <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">
                                    Teilweise
                                </span>

                            @else

                                <span class="rounded-full bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700">
                                    Offen
                                </span>

                            @endif

                            @if($warning = $this->eventGroupWarning($event))
                                <div class="md:mt-1 md:block">
                                    <span class="inline-flex rounded-full bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700">
                                        ⚠ {{ $warning }}
                                    </span>
                                </div>
                            @endif

                        </td>

                    </tr>

                @empty

                    <tr class="block md:table-row">

                        <td
                            colspan="4"
                            class="block px-6 py-12 text-center text-sm text-slate-500 md:table-cell"
                        >
                            Für diesen Zeitraum wurden noch keine Diensttermine angelegt.
                        </td>

                    </tr>

                @endforelse

                </tbody>

            </table>

        </div>

    </section>

</div>
