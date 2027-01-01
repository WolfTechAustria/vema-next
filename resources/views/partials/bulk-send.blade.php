{{--
    Laufender Sammelversand: Die Seite ruft Abschnitt für Abschnitt ab, bis alles versendet ist.
    Erwartet $heading sowie $bulkSend mit queue, total und failures; die Komponente
    braucht dazu continueBulkSend() und stopBulkSend().
--}}
@php
    $done = $bulkSend['total'] - count($bulkSend['queue']);
    $percent = (int) round($done / max(1, $bulkSend['total']) * 100);
    $failed = count($bulkSend['failures']);
@endphp

<div
    wire:key="bulk-send"
    x-data="{
        stopping: false,
        interrupted: false,
        async run() {
            {{-- Einmal merken: Ist der Dialog entfernt, liefert ein neues $wire nie mehr „fertig“ und die Schleife liefe endlos. --}}
            const wire = $wire;
            const dialog = this.$root;
            this.interrupted = false;

            try {
                while (wire.bulkSend && ! this.stopping && dialog.isConnected) {
                    await wire.continueBulkSend();
                }

                if (wire.bulkSend && dialog.isConnected) {
                    await wire.stopBulkSend();
                }
            } catch (error) {
                this.interrupted = true;
            }
        },
    }"
    x-init="run()"
    x-on:beforeunload.window="$event.preventDefault()"
    role="dialog"
    aria-modal="true"
    aria-labelledby="bulk-send-title"
    class="fixed inset-0 z-[10000] flex items-center justify-center bg-slate-900/40 p-4"
>
    <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
        <h3 id="bulk-send-title" class="text-lg font-semibold text-slate-900">
            {{ $heading }}
        </h3>

        <p class="mt-3 text-sm font-medium text-slate-700" aria-live="polite">{{ $done }} von {{ $bulkSend['total'] }} E-Mails erledigt</p>

        <div class="mt-2 h-3 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
            <div class="h-full rounded-full bg-green-600 transition-all duration-500" style="width: {{ $percent }}%"></div>
        </div>

        @if($failed > 0)
            <p class="mt-3 text-sm text-amber-800">⚠ {{ $failed }} nicht versendet. Die Namen siehst du am Ende.</p>
        @endif

        <p x-show="! interrupted" class="mt-3 text-sm text-slate-500">Bitte diese Seite offen lassen, bis der Versand fertig ist.</p>

        <p x-show="interrupted" x-cloak class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800">
            Der Versand wurde unterbrochen. Mit „Weiter senden“ geht es beim Rest weiter, niemand bekommt die E-Mail doppelt.
        </p>

        <div class="mt-6 flex justify-end gap-2">
            <button
                type="button"
                x-on:click="stopping = true; if (interrupted) run()"
                x-bind:disabled="stopping"
                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
            >
                <span x-text="stopping ? 'Wird angehalten …' : 'Anhalten'">Anhalten</span>
            </button>
            <button type="button" x-show="interrupted" x-cloak x-on:click="stopping = false; run()" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Weiter senden</button>
        </div>
    </div>
</div>
