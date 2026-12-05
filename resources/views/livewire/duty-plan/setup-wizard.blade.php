<section class="rounded-xl border border-slate-200 bg-white shadow-sm">

    {{-- Fortschritt --}}
    <div class="border-b border-slate-200 px-4 py-4 sm:px-6">
        <div class="flex items-center justify-between gap-3">
            <h3 class="font-semibold text-slate-900">Neuer Dienstplan</h3>
            <button type="button" wire:click="cancel" class="text-sm text-slate-500 hover:text-slate-700">
                {{ $planId ? 'Assistent schließen' : 'Abbrechen' }}
            </button>
        </div>

        <ol class="mt-4 grid grid-cols-5 gap-1 sm:gap-2">
            @foreach(\App\Livewire\DutyPlan\SetupWizard::STEPS as $number => $label)
                <li class="text-center">
                    <div @class([
                        'h-1.5 rounded-full',
                        'bg-slate-900' => $number <= $step,
                        'bg-slate-200' => $number > $step,
                    ])></div>
                    <div @class([
                        'mt-1 truncate text-[11px] sm:text-xs',
                        'font-semibold text-slate-900' => $number === $step,
                        'text-slate-500' => $number !== $step,
                    ])>
                        {{ $number }}. {{ $label }}
                    </div>
                </li>
            @endforeach
        </ol>
    </div>

    <div class="space-y-4 p-4 sm:p-6">

        @error('step')
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>
        @enderror

        @if($stepResult)
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ $stepResult }}</div>
        @endif

        {{-- 1. Grunddaten --}}
        @if($step === 1)
            <p class="text-sm text-slate-600">
                Wie heißt der Plan und für welchen Zeitraum gilt er? Danach führt dich der Assistent durch alle weiteren Schritte.
            </p>

            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Name</label>
                    <input wire:model="name" type="text" placeholder="z. B. Saison 2027" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Von</label>
                    <input wire:model="dateFrom" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @error('dateFrom') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Bis</label>
                    <input wire:model="dateTo" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @error('dateTo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <label class="flex items-center gap-3">
                <input type="checkbox" wire:model="excludeHolidays" class="rounded border-slate-300">
                <span class="text-sm font-medium text-slate-700">Österreichische Feiertage auslassen</span>
            </label>

            @if($plans->isNotEmpty())
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Dienstbezeichnungen und Helfer übernehmen von</label>
                    <select wire:model="sourcePlanId" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 md:w-auto">
                        <option value="">– nichts übernehmen, neu beginnen –</option>
                        @foreach($plans as $existing)
                            <option value="{{ $existing->planID }}">{{ $existing->name }} ({{ $existing->date_from->format('d.m.Y') }} – {{ $existing->date_to->format('d.m.Y') }})</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Termine und Einteilungen werden nicht übernommen.</p>
                </div>
            @endif

            <div class="flex justify-end">
                <button type="button" wire:click="createPlan" class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                    Plan anlegen und weiter
                </button>
            </div>
        @endif

        {{-- 2. Dienstbezeichnungen --}}
        @if($step === 2)
            <p class="text-sm text-slate-600">
                Welche Dienste gibt es (z. B. Bar, Kassa, Aufsicht), an welchen Wochentagen und mit wie vielen Helfern?
                @if($roleCount > 0)
                    Es sind bereits <strong>{{ $roleCount }}</strong> Dienstbezeichnungen angelegt – passe sie bei Bedarf an.
                @endif
            </p>

            <livewire:duty-plan.roles-editor :plan-id="$planId" :key="'wizard-roles-'.$planId" />
        @endif

        {{-- 3. Helfer --}}
        @if($step === 3)
            <p class="text-sm text-slate-600">
                Wer hilft bei diesem Plan mit und an welchen Wochentagen?
                Aktuell sind <strong>{{ $volunteerCount }}</strong> Helfer zugeordnet.
            </p>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('duty-plan.volunteers', ['plan' => $planId]) }}" wire:navigate
                   class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Helfer verwalten
                </a>

                @if($source && $source->planID !== $planId)
                    <button type="button" wire:click="copyVolunteers"
                            class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Helfer von „{{ $source->name }}“ übernehmen
                    </button>
                @endif
            </div>

            <p class="text-xs text-slate-500">
                „Helfer verwalten“ öffnet die Helferliste dieses Plans. Den Assistenten findest du danach über „Zurück zum Dienstplan“ und die Statusleiste wieder.
            </p>
        @endif

        {{-- 4. Termine --}}
        @if($step === 4)
            <p class="text-sm text-slate-600">
                VEMA legt jetzt für jeden Tag im Zeitraum die passenden Diensttermine an –
                voraussichtlich <strong>{{ $estimatedEvents }}</strong> Termine
                ({{ $plan->date_from->format('d.m.Y') }} – {{ $plan->date_to->format('d.m.Y') }}{{ $plan->exclude_holidays ? ', ohne Feiertage' : '' }}).
            </p>

            <button type="button" wire:click="generateEvents" wire:loading.attr="disabled" wire:target="generateEvents"
                    class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50">
                <span wire:loading.remove wire:target="generateEvents">Termine erzeugen</span>
                <span wire:loading wire:target="generateEvents">Termine werden erzeugt ...</span>
            </button>
        @endif

        {{-- 5. Einteilung --}}
        @if($step === 5)
            <p class="text-sm text-slate-600">
                Zum Schluss verteilt VEMA die {{ $volunteerCount }} Helfer fair auf alle Termine – unter Berücksichtigung von
                Wochentagen, Abwesenheiten, Fähigkeiten und Pflichtgruppen. Einzelne Termine kannst du danach jederzeit von Hand ändern.
            </p>

            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="assign" wire:loading.attr="disabled" wire:target="assign"
                        class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50">
                    <span wire:loading.remove wire:target="assign">Automatisch einteilen</span>
                    <span wire:loading wire:target="assign">Einteilung läuft ...</span>
                </button>

                <button type="button" wire:click="finish"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Lieber selbst einteilen
                </button>
            </div>
        @endif

        @if($step >= 2)
            <div class="flex justify-between border-t border-slate-100 pt-4">
                <button type="button" wire:click="back" @disabled($step === 2)
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-40">
                    ← Zurück
                </button>

                @if($step < 5)
                    <button type="button" wire:click="next"
                            class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        {{ $step === 4 ? 'Überspringen' : 'Weiter' }} →
                    </button>
                @endif
            </div>
        @endif

    </div>

</section>
