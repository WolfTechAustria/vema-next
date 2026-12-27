<div class="space-y-5">

    <div>
        <h1 class="text-2xl font-bold tracking-tight">Widerrufe</h1>
        <p class="mt-1 text-sm text-slate-500">
            Bitte Widerrufsrecht und Absender prüfen, dann das Abo in Stripe beenden und den Betrag binnen 14 Tagen ab Eingang erstatten. VEMA macht das nicht automatisch.
        </p>
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Eingegangen</th>
                    <th class="px-4 py-3">Verein</th>
                    <th class="px-4 py-3">Absender</th>
                    <th class="px-4 py-3">Vertrag</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                @forelse($withdrawals as $withdrawal)
                    <tr wire:key="withdrawal-{{ $withdrawal->id }}" class="align-top">
                        <td class="whitespace-nowrap px-4 py-3">{{ $withdrawal->received_at->format('d.m.Y H:i') }}</td>
                        <td class="px-4 py-3">
                            {{ $withdrawal->club }}
                            @if($withdrawal->tenant)
                                <a href="{{ route('central.admin.tenants.show', $withdrawal->tenant) }}" wire:navigate class="block text-xs text-slate-500 underline">{{ $withdrawal->tenant->name }}</a>
                            @else
                                <span class="block text-xs text-amber-700">keinem Verein zugeordnet</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            {{ $withdrawal->name }}
                            <span class="block text-xs text-slate-500">{{ $withdrawal->email }}</span>
                        </td>
                        <td class="whitespace-pre-line px-4 py-3">{{ $withdrawal->contract }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            @if($withdrawal->processed_at)
                                <span class="text-emerald-700">Erledigt am {{ $withdrawal->processed_at->format('d.m.Y') }}</span>
                            @else
                                <span class="font-medium text-red-700">Offen</span>
                            @endif
                            <button type="button" wire:click="toggleProcessed({{ $withdrawal->id }})" class="mt-1 block text-xs text-slate-600 underline">
                                {{ $withdrawal->processed_at ? 'Wieder öffnen' : 'Als erledigt markieren' }}
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">Keine Widerrufe eingegangen.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $withdrawals->links() }}

</div>
