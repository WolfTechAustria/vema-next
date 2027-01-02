<div class="space-y-4">

    @include('partials.flash-messages')

    @if(! $allowed)

        <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <h3 class="font-semibold text-slate-900">Kontoauszug-Abgleich</h3>
            <p class="mt-1 text-sm text-slate-500">
                Zahlungseingänge aus dem Kontoauszug automatisch den Mitgliedsbeiträgen zuordnen und ins Kassabuch buchen.
                Diese Funktion ist in deinem Paket nicht enthalten.
            </p>
        </section>

    @elseif($step === 'upload')

        <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <h3 class="font-semibold text-slate-900">Kontoauszug einlesen</h3>
            <p class="mt-1 text-sm text-slate-500">
                Exportiere im Online-Banking die Umsätze als <strong>CAMT.053 (XML)</strong> oder <strong>CSV</strong> und lade die Datei hier hoch.
                VEMA ordnet die Zahlungseingänge den offenen Beiträgen zu – sicher über die Zahlungsreferenz (z. B. MB2026-00042), sonst als Vorschlag über Name oder IBAN.
                Nichts wird verbucht, bevor du die Liste geprüft hast.
            </p>

            <div class="mt-4">
                <x-upload-guard :max-kb="\App\Livewire\MembershipFees\BankImport::MAX_KB">
                    <input type="file" wire:model="statement" accept=".xml,.csv,.txt" class="block w-full text-sm">
                </x-upload-guard>
                <div wire:loading wire:target="statement" class="mt-2 text-sm text-slate-500">Kontoauszug wird gelesen …</div>
                <x-upload-error field="statement" :max-kb="\App\Livewire\MembershipFees\BankImport::MAX_KB" />
            </div>
        </section>

    @elseif($step === 'mapping')

        <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <h3 class="font-semibold text-slate-900">Spalten zuordnen</h3>
            <p class="mt-1 text-sm text-slate-500">VEMA hat die Spalten vorbelegt. Bitte kurz prüfen – die Zuordnung wird für den nächsten Import gemerkt.</p>

            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($fields as $field => $label)
                    <label class="block text-sm">
                        <span class="mb-1 block font-medium text-slate-700">{{ $label }}@if(in_array($field, ['date', 'amount'], true)) *@endif</span>
                        <select wire:model="mapping.{{ $field }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="">– keine –</option>
                            @foreach($csvHeaders as $index => $header)
                                <option value="{{ $index }}">{{ $header }}</option>
                            @endforeach
                        </select>
                    </label>
                @endforeach
            </div>

            @error('mapping') <p class="mt-3 text-sm text-red-600">{{ $message }}</p> @enderror

            <div class="mt-4 overflow-x-auto rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50">
                        <tr>
                            @foreach($csvHeaders as $header)
                                <th class="whitespace-nowrap px-3 py-2 text-left font-semibold text-slate-500">{{ $header }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach(array_slice($csvRows, 0, 3) as $row)
                            <tr>
                                @foreach($row as $value)
                                    <td class="max-w-[16rem] truncate whitespace-nowrap px-3 py-2 text-slate-700">{{ $value }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex flex-wrap justify-end gap-2">
                <button type="button" wire:click="resetImport" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Abbrechen</button>
                <button type="button" wire:click="applyMapping" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Weiter zur Prüfung</button>
            </div>
        </section>

    @else

        @php
            $badges = [
                'sure' => ['sicher', 'bg-green-100 text-green-800'],
                'suggestion' => ['Vorschlag', 'bg-amber-100 text-amber-800'],
                'none' => ['keine Zuordnung', 'bg-slate-100 text-slate-600'],
            ];
        @endphp

        <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-4 sm:px-6">
                <div>
                    <h3 class="font-semibold text-slate-900">Zahlungseingänge prüfen</h3>
                    <p class="mt-1 text-sm text-slate-500">Angehakte Zahlungen werden als bezahlt markiert und als Einnahme ins Kassabuch gebucht.</p>
                </div>
                <button type="button" wire:click="resetImport" class="text-sm font-medium text-slate-600 hover:text-slate-900">Anderen Auszug einlesen</button>
            </div>

            <ul class="divide-y divide-slate-100">
                @foreach($rows as $index => $row)
                    @php
                        $entry = $row['entryID'] ? $openEntries->get($row['entryID']) : null;
                        $payment = $row['payment'];
                    @endphp
                    <li wire:key="bank-row-{{ $row['hash'] }}" @class(['flex gap-3 px-4 py-3 sm:px-6', 'opacity-50' => $row['known']])>
                        <input
                            type="checkbox"
                            class="mt-1 rounded border-slate-300"
                            @checked($row['take'])
                            @disabled($row['known'] || ! $entry)
                            wire:click="toggleTake({{ $index }})"
                            aria-label="Zahlung übernehmen"
                        >

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                                <span class="truncate text-sm font-medium text-slate-900">{{ $payment['debtorName'] ?: 'Unbekannter Auftraggeber' }}</span>
                                <span class="text-sm font-semibold text-slate-900">{{ number_format($payment['amount'], 2, ',', '.') }} €</span>
                            </div>
                            <div class="truncate text-xs text-slate-500">
                                {{ \Carbon\Carbon::parse($payment['bookingDate'])->format('d.m.Y') }}@if($payment['remittance']) · {{ $payment['remittance'] }}@endif
                            </div>

                            <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs">
                                @if($row['known'])
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-600">
                                        {{ $row['known'] === 'matched' ? 'schon verbucht' : 'ausgeblendet' }}
                                    </span>
                                @else
                                    <span class="rounded-full px-2 py-0.5 font-medium {{ $badges[$row['confidence']][1] }}">{{ $badges[$row['confidence']][0] }}</span>

                                    @if($entry)
                                        <span class="font-medium text-slate-700">
                                            → {{ $entry->member->full_name }} · {{ $entry->year?->year }} · {{ number_format($amountOf($entry), 2, ',', '.') }} €
                                        </span>
                                        <button type="button" wire:click="startAssign({{ $index }})" class="text-slate-500 underline hover:text-slate-800">ändern</button>
                                        <button type="button" wire:click="removeAssignment({{ $index }})" class="text-slate-500 underline hover:text-slate-800">entfernen</button>
                                    @else
                                        <button type="button" wire:click="startAssign({{ $index }})" class="font-medium text-slate-700 underline hover:text-slate-900">Beitrag zuordnen</button>
                                    @endif

                                    @if($row['reason'])
                                        <span class="w-full text-slate-400 sm:w-auto">{{ $row['reason'] }}</span>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="sticky bottom-0 flex flex-col gap-3 rounded-b-xl border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div class="text-sm text-slate-700">
                    <strong>{{ $takeCount }}</strong> Zahlung(en) · <strong>{{ number_format($takeSum, 2, ',', '.') }} €</strong>
                    werden als bezahlt markiert und ins Kassabuch gebucht.
                    @if($withoutCashBook > 0)
                        <span class="block text-amber-700">⚠ {{ $withoutCashBook }} davon liegen in keinem offenen Kassabuchjahr – sie werden nur abgehakt.</span>
                    @endif
                </div>
                <button
                    type="button"
                    wire:click="apply"
                    wire:loading.attr="disabled"
                    wire:confirm="{{ $takeCount }} Zahlung(en) jetzt verbuchen?"
                    @disabled($takeCount === 0 && collect($rows)->where('known', null)->isEmpty())
                    class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                >
                    Übernehmen
                </button>
            </div>
        </section>

    @endif

    @if($allowed && $openTransactions->isNotEmpty() && $step !== 'review')
        <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-4 sm:px-6">
                <div>
                    <h3 class="font-semibold text-slate-900">Offene Zahlungen</h3>
                    <p class="mt-1 text-sm text-slate-500">Eingänge aus früheren Auszügen ohne Zuordnung – z. B. Spenden oder Zahlungen ohne Verwendungszweck.</p>
                </div>
                <button type="button" wire:click="ignoreAllOpen" wire:confirm="Alle offenen Zahlungen ausblenden?" class="text-sm font-medium text-slate-600 hover:text-slate-900">Alle ausblenden</button>
            </div>

            <ul class="divide-y divide-slate-100">
                @foreach($openTransactions as $transaction)
                    <li wire:key="open-transaction-{{ $transaction->transactionID }}" class="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <div class="min-w-0">
                            <div class="truncate text-sm font-medium text-slate-900">
                                {{ $transaction->debtor_name ?: 'Unbekannter Auftraggeber' }} · {{ number_format((float) $transaction->amount, 2, ',', '.') }} €
                            </div>
                            <div class="truncate text-xs text-slate-500">{{ $transaction->booking_date->format('d.m.Y') }}@if($transaction->remittance) · {{ $transaction->remittance }}@endif</div>
                        </div>
                        <div class="flex shrink-0 gap-4 text-xs font-medium">
                            <button type="button" wire:click="startAssign(null, {{ $transaction->transactionID }})" class="text-slate-700 hover:text-slate-900">Beitrag zuordnen</button>
                            <button type="button" wire:click="ignoreTransaction({{ $transaction->transactionID }})" class="text-slate-500 hover:text-slate-800">Ausblenden</button>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Beitrag zuordnen --}}
    @if($assigningRow !== null || $assigningTransaction !== null)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/40 p-0 sm:items-center sm:p-4" wire:keydown.escape.window="cancelAssign">
            <div class="flex max-h-[85vh] w-full max-w-lg flex-col rounded-t-2xl bg-white shadow-xl sm:rounded-2xl">
                <div class="border-b border-slate-200 px-4 py-3">
                    <h3 class="font-semibold text-slate-900">Offenen Beitrag wählen</h3>
                    <input
                        type="search"
                        wire:model.live.debounce.250ms="entrySearch"
                        placeholder="Name oder Zahlungsreferenz …"
                        autofocus
                        class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-2"
                    >
                    @error('assign') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <ul class="flex-1 divide-y divide-slate-100 overflow-y-auto">
                    @forelse($searchResults as $result)
                        <li wire:key="assign-entry-{{ $result->entryID }}">
                            <button type="button" wire:click="chooseEntry({{ $result->entryID }})" class="flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left text-sm hover:bg-slate-50">
                                <span class="truncate">{{ $result->member->surname }} {{ $result->member->name }} <span class="text-slate-400">· {{ app(\App\Services\MembershipFeePaymentReference::class)->for($result) }}</span></span>
                                <span class="shrink-0 font-medium">{{ number_format($amountOf($result), 2, ',', '.') }} €</span>
                            </button>
                        </li>
                    @empty
                        <li class="px-4 py-6 text-center text-sm text-slate-500">Kein offener Beitrag gefunden.</li>
                    @endforelse
                </ul>

                <div class="border-t border-slate-200 px-4 py-3 text-right">
                    <button type="button" wire:click="cancelAssign" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Abbrechen</button>
                </div>
            </div>
        </div>
    @endif

</div>
