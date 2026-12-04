<section class="rounded-xl border border-slate-200 bg-white shadow-sm">

    <div class="flex flex-col gap-3 border-b border-slate-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h3 class="font-semibold text-slate-900">Helfer-Übersicht</h3>
            <p class="mt-1 text-sm text-slate-500">
                Dienste je Helfer von {{ \Carbon\Carbon::parse($dateFrom)->format('d.m.Y') }} bis {{ \Carbon\Carbon::parse($dateTo)->format('d.m.Y') }}.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('duty-plan.volunteers', ['plan' => $planId]) }}" wire:navigate
               class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Helfer verwalten
            </a>
            <a href="{{ route('duty-plan.absences') }}" wire:navigate
               class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Abwesenheit eintragen
            </a>
        </div>
    </div>

    @if($rows->isEmpty())
        <p class="px-6 py-10 text-center text-sm text-slate-500">
            Diesem Dienstplan sind noch keine aktiven Helfer zugeordnet.
        </p>
    @else
        <div class="grid grid-cols-3 gap-3 border-b border-slate-100 px-4 py-4 text-center sm:px-6">
            <div>
                <div class="text-xl font-semibold text-slate-900">{{ number_format($summary['average'], 1, ',', '.') }}</div>
                <div class="text-xs text-slate-500">Dienste im Schnitt</div>
            </div>
            <div>
                <div class="text-xl font-semibold text-slate-900">{{ $summary['min'] }}</div>
                <div class="text-xs text-slate-500">am wenigsten</div>
            </div>
            <div>
                <div class="text-xl font-semibold text-slate-900">{{ $summary['max'] }}</div>
                <div class="text-xs text-slate-500">am meisten</div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="block min-w-full md:table md:divide-y md:divide-slate-200">
                <thead class="hidden bg-slate-50 md:table-header-group">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Helfer</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Dienste</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Geleistet</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Kommend</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Abwesenheiten</th>
                    </tr>
                </thead>

                <tbody class="block divide-y divide-slate-100 md:table-row-group">
                    @foreach($rows as $row)
                        <tr wire:key="helper-{{ $row['key'] }}" class="flex flex-wrap items-center gap-x-4 gap-y-1 p-4 md:table-row md:p-0">
                            <td class="w-full md:w-auto md:table-cell md:px-6 md:py-3">
                                <span class="font-medium text-slate-900">{{ $row['name'] }}</span>
                                @if($row['external'])
                                    <span class="ml-1 text-xs text-slate-400">extern</span>
                                @endif
                                @if($row['deviation'] === 'high')
                                    <span class="ml-2 rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">viele Dienste</span>
                                @elseif($row['deviation'] === 'low')
                                    <span class="ml-2 rounded-full bg-sky-50 px-2 py-0.5 text-xs font-medium text-sky-700">wenige Dienste</span>
                                @endif
                            </td>
                            <td class="text-sm md:table-cell md:px-6 md:py-3 md:text-right">
                                <span class="text-slate-400 md:hidden">Dienste</span>
                                <span class="font-semibold text-slate-900">{{ $row['total'] }}</span>
                            </td>
                            <td class="text-sm text-slate-600 md:table-cell md:px-6 md:py-3 md:text-right">
                                <span class="text-slate-400 md:hidden">geleistet</span> {{ $row['done'] }}
                            </td>
                            <td class="text-sm text-slate-600 md:table-cell md:px-6 md:py-3 md:text-right">
                                <span class="text-slate-400 md:hidden">kommend</span> {{ $row['upcoming'] }}
                            </td>
                            <td class="w-full text-sm md:w-auto md:table-cell md:px-6 md:py-3">
                                @forelse($row['absences'] as $absence)
                                    <span class="mr-1 inline-block rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-700">abwesend {{ $absence }}</span>
                                @empty
                                    <span class="text-slate-400 hidden md:inline">–</span>
                                @endforelse
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

</section>
