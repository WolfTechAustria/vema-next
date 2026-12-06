@php
    $editable = (bool) $selectedYear->active;
@endphp

<div class="space-y-4">

    <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-4 py-4 sm:px-6">
            <h3 class="font-semibold text-slate-900">Standardbetrag {{ $selectedYear->year }}</h3>
            <p class="mt-1 text-sm text-slate-500">
                {{ $selectedYear->display_name }}@if($selectedYear->due_date) · fällig am {{ $selectedYear->due_date->format('d.m.Y') }}@endif.
                Einzelne Beträge änderst du direkt in der Liste.
            </p>
        </div>

        <div class="flex flex-col gap-3 p-4 sm:flex-row sm:flex-wrap sm:items-end sm:p-6">
            <div>
                <label for="default-amount" class="mb-1 block text-sm font-medium text-slate-700">Betrag</label>
                <div class="flex items-center gap-2">
                    <input id="default-amount" type="text" wire:model="defaultAmount" class="w-32 rounded-lg border border-slate-300 px-3 py-2 text-right disabled:bg-slate-100" placeholder="0,00" @disabled(! $editable)>
                    <span class="text-sm text-slate-500">€</span>
                </div>
                @error('defaultAmount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <button type="button" wire:click="saveDefaultAmount" @disabled(! $editable) class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50">
                Speichern
            </button>

            <button
                type="button"
                wire:click="applyDefaultAmount"
                wire:confirm="Standardbetrag wirklich auf alle offenen Beiträge dieses Jahres anwenden?"
                @disabled(! $editable)
                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
            >
                Auf alle offenen Beiträge anwenden
            </button>
        </div>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-4 py-4 sm:px-6">
            <h3 class="font-semibold text-slate-900">Erinnerungsregeln</h3>
            <p class="mt-1 text-sm text-slate-500">Ab wann eine Erinnerung als fällig gilt – gezählt ab der Fälligkeit bzw. der letzten Erinnerung.</p>
        </div>

        <div class="grid gap-4 p-4 sm:grid-cols-3 sm:p-6">
            <div>
                <label for="first-reminder" class="mb-1 block text-sm font-medium text-slate-700">Erste Erinnerung nach Tagen</label>
                <input id="first-reminder" type="number" min="0" wire:model="firstReminderAfterDays" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('firstReminderAfterDays') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="reminder-interval" class="mb-1 block text-sm font-medium text-slate-700">Abstand zwischen Erinnerungen (Tage)</label>
                <input id="reminder-interval" type="number" min="1" wire:model="reminderIntervalDays" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('reminderIntervalDays') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="max-reminders" class="mb-1 block text-sm font-medium text-slate-700">Maximale Erinnerungen</label>
                <input id="max-reminders" type="number" min="1" max="10" wire:model="maxReminders" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('maxReminders') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="border-t border-slate-200 bg-slate-50 px-4 py-3 sm:px-6">
            <button type="button" wire:click="saveReminderSettings" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                Erinnerungsregeln speichern
            </button>
        </div>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
        <h3 class="font-semibold text-slate-900">Kassabuch</h3>

        <label class="mt-3 flex items-start gap-3">
            <input type="checkbox" wire:model.live="manualPaymentsToCashBook" class="mt-0.5 rounded border-slate-300">
            <span class="text-sm">
                <span class="font-medium text-slate-800">Von Hand abgehakte Beiträge ins Kassabuch buchen</span>
                <span class="mt-0.5 block text-slate-500">
                    Bei „✓ Bezahlt“ entsteht dann automatisch eine Einnahme „Mitgliedsbeitrag“ im offenen Vereinsjahr.
                    Wird der Beitrag wieder auf offen gesetzt, verschwindet die Buchung.
                    Zahlungen aus dem Kontoauszug-Abgleich werden immer gebucht.
                </span>
            </span>
        </label>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
        <h3 class="font-semibold text-slate-900">Beitragsjahr {{ $editable ? 'abschließen' : 'wieder öffnen' }}</h3>
        <p class="mt-1 text-sm text-slate-500">
            {{ $editable
                ? 'Nach dem Abschluss können Beträge und Status dieses Jahres nicht mehr geändert werden.'
                : 'Das Jahr ist abgeschlossen. Zum Korrigieren kannst du es wieder öffnen.' }}
        </p>

        <button
            type="button"
            wire:click="toggleYearActive"
            wire:confirm="{{ $editable ? 'Dieses Beitragsjahr wirklich abschließen? Danach sind keine Änderungen mehr möglich.' : 'Dieses Beitragsjahr wieder zur Bearbeitung öffnen?' }}"
            class="mt-4 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
        >
            {{ $editable ? 'Beitragsjahr abschließen' : 'Beitragsjahr wieder öffnen' }}
        </button>
    </section>

</div>
