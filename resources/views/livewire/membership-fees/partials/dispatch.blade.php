{{-- Geführter Versand: die passenden Mitglieder sucht VEMA selbst aus. --}}
@php
    $cards = [
        [
            'title' => 'Vorschreibungen versenden',
            'text' => 'An alle offenen Beiträge, die noch keine Vorschreibung erhalten haben.',
            'groups' => $pendingPrescriptions,
            'send' => 'sendPendingPrescriptions',
            'print' => 'printPendingPrescriptions',
            'confirm' => 'Vorschreibungen jetzt per E-Mail versenden?',
            'empty' => 'Alle offenen Beiträge haben bereits eine Vorschreibung.',
            'tone' => 'slate',
        ],
        [
            'title' => 'Fällige Erinnerungen',
            'text' => 'Offene Beiträge, bei denen laut den Erinnerungsregeln die nächste Erinnerung fällig ist.',
            'groups' => $dueReminders,
            'send' => 'sendDueReminders',
            'print' => 'printDueReminders',
            'confirm' => 'Fällige Erinnerungen jetzt per E-Mail versenden?',
            'empty' => 'Derzeit ist keine Erinnerung fällig.',
            'tone' => 'amber',
        ],
    ];
@endphp

<div class="grid gap-4 lg:grid-cols-2">
    @foreach($cards as $card)
        @php
            $emailCount = $card['groups']['email']->count();
            $postCount = $card['groups']['post']->count();
        @endphp

        <section class="flex flex-col rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <h3 class="font-semibold text-slate-900">{{ $card['title'] }}</h3>
            <p class="mt-1 text-sm text-slate-500">{{ $card['text'] }}</p>

            @if($emailCount + $postCount === 0)
                <p class="mt-4 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-800">✓ {{ $card['empty'] }}</p>
            @else
                <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                    <div class="rounded-lg bg-slate-50 px-3 py-2">
                        <dt class="text-slate-500">per E-Mail</dt>
                        <dd class="text-xl font-bold text-slate-900">{{ $emailCount }}</dd>
                    </div>
                    <div class="rounded-lg bg-slate-50 px-3 py-2">
                        <dt class="text-slate-500">per Post (ohne E-Mail)</dt>
                        <dd class="text-xl font-bold text-slate-900">{{ $postCount }}</dd>
                    </div>
                </dl>

                <div class="mt-4 flex flex-wrap gap-2">
                    @if($emailCount > 0)
                        <button
                            type="button"
                            wire:click="{{ $card['send'] }}"
                            wire:confirm="{{ $card['confirm'] }} ({{ $emailCount }})"
                            @class([
                                'rounded-lg px-4 py-2 text-sm font-semibold text-white',
                                'bg-slate-900 hover:bg-slate-800' => $card['tone'] === 'slate',
                                'bg-amber-600 hover:bg-amber-700' => $card['tone'] === 'amber',
                            ])
                        >
                            Per E-Mail senden ({{ $emailCount }})
                        </button>
                    @endif

                    @if($postCount > 0)
                        <button
                            type="button"
                            wire:click="{{ $card['print'] }}"
                            class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            PDF für Post ({{ $postCount }})
                        </button>
                    @endif
                </div>

                @if($postCount > 0)
                    <p class="mt-2 text-xs text-slate-500">Das PDF enthält einen Brief je Mitglied. Die Briefe gelten damit als per Post versendet.</p>
                @endif
            @endif
        </section>
    @endforeach

    <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
        <h3 class="font-semibold text-slate-900">Listen und Ausdrucke</h3>
        <p class="mt-1 text-sm text-slate-500">Zum Nachsehen oder Mitnehmen – ohne den Versandstand zu ändern.</p>

        <div class="mt-4 flex flex-wrap gap-2">
            <a href="{{ route('membership-fees.open-overview', $selectedYear->yearID) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Liste offener Beiträge (PDF)</a>
            <a href="{{ route('membership-fees.prescriptions.all', $selectedYear->yearID) }}" target="_blank" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Alle offenen Vorschreibungen (PDF)</a>
        </div>

        <p class="mt-3 text-xs text-slate-500">
            Einzelne Mitglieder: im Reiter <button type="button" wire:click="setTab('beitraege')" class="font-medium underline">Beiträge</button> ankreuzen und über die Leiste oben versenden.
        </p>
    </section>

    @if($sepaEnabled)
        <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <h3 class="font-semibold text-slate-900">SEPA-Lastschrift</h3>
            <p class="mt-1 text-sm text-slate-500">
                {{ $sepaCandidates }} offene {{ $sepaCandidates === 1 ? 'Beitrag hat' : 'Beiträge haben' }} ein gültiges Lastschriftmandat.
            </p>

            <a href="{{ route('membership-fees.sepa', $selectedYear->yearID) }}" wire:navigate class="mt-4 inline-flex rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Zur SEPA-Lastschrift →
            </a>
        </section>
    @endif
</div>
