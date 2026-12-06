@php
    $money = fn (float $amount) => number_format($amount, 2, ',', '.').' €';
@endphp

<div class="space-y-4">

    {{-- Jahresvergleich --}}
    <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-4 py-4 sm:px-6">
            <h3 class="font-semibold text-slate-900">Jahresvergleich</h3>
            <p class="mt-1 text-sm text-slate-500">Soll ohne befreite Beiträge; die Zahlungsquote bezieht sich auf den Betrag.</p>
        </div>

        @if($comparison === [])
            <p class="p-4 text-sm text-slate-500 sm:p-6">Noch kein Beitragsjahr angelegt.</p>
        @else
            {{-- Handy: Karten --}}
            <ul class="divide-y divide-slate-100 sm:hidden">
                @foreach($comparison as $row)
                    <li wire:key="comparison-card-{{ $row['year']->yearID }}" class="space-y-2 px-4 py-3">
                        <div class="flex items-baseline justify-between">
                            <span class="font-semibold text-slate-900">{{ $row['year']->year }}</span>
                            <span class="text-sm font-semibold text-slate-900">
                                {{ $row['rate'] !== null ? number_format($row['rate'], 1, ',', '.').' %' : '–' }}
                                @if($row['rateChange'] !== null)
                                    <span @class(['ml-1 text-xs', 'text-green-700' => $row['rateChange'] >= 0, 'text-red-700' => $row['rateChange'] < 0])>{{ $row['rateChange'] >= 0 ? '▲' : '▼' }} {{ number_format(abs($row['rateChange']), 1, ',', '.') }}</span>
                                @endif
                            </span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, $row['rate'] ?? 0) }}%"></div>
                        </div>
                        <div class="grid grid-cols-3 gap-2 text-xs text-slate-500">
                            <div>Soll<br><span class="font-medium text-slate-800">{{ $money($row['total']['amount']) }}</span></div>
                            <div>Bezahlt<br><span class="font-medium text-emerald-700">{{ $money($row['paid']['amount']) }}</span></div>
                            <div>Offen<br><span class="font-medium text-amber-700">{{ $money($row['open']['amount']) }}</span></div>
                        </div>
                    </li>
                @endforeach
            </ul>

            {{-- Desktop: Tabelle --}}
            <div class="hidden overflow-x-auto sm:block">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-6 py-3 text-left">Jahr</th>
                            <th class="px-4 py-3 text-right">Soll</th>
                            <th class="px-4 py-3 text-right">Bezahlt</th>
                            <th class="px-4 py-3 text-right">Offen</th>
                            <th class="px-4 py-3 text-right">Befreit</th>
                            <th class="w-56 px-6 py-3 text-left">Zahlungsquote</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($comparison as $row)
                            <tr wire:key="comparison-row-{{ $row['year']->yearID }}" @class(['bg-slate-50/60' => $year && $row['year']->yearID === $year->yearID])>
                                <td class="px-6 py-3 font-semibold text-slate-900">{{ $row['year']->year }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">{{ $money($row['total']['amount']) }}<div class="text-xs text-slate-400">{{ $row['total']['count'] }} Beiträge</div></td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-emerald-700">{{ $money($row['paid']['amount']) }}<div class="text-xs text-slate-400">{{ $row['paid']['count'] }}</div></td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-amber-700">{{ $money($row['open']['amount']) }}<div class="text-xs text-slate-400">{{ $row['open']['count'] }}</div></td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-slate-500">{{ $row['exempt']['count'] }}</td>
                                <td class="px-6 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, $row['rate'] ?? 0) }}%"></div>
                                        </div>
                                        <span class="w-24 whitespace-nowrap text-right font-medium text-slate-900">
                                            {{ $row['rate'] !== null ? number_format($row['rate'], 1, ',', '.').' %' : '–' }}
                                            @if($row['rateChange'] !== null)
                                                <span @class(['block text-xs font-normal', 'text-green-700' => $row['rateChange'] >= 0, 'text-red-700' => $row['rateChange'] < 0])>
                                                    {{ $row['rateChange'] >= 0 ? '▲' : '▼' }} {{ number_format(abs($row['rateChange']), 1, ',', '.') }} Pkt.
                                                </span>
                                            @endif
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if($year)
        <div class="grid gap-4 lg:grid-cols-2">

            {{-- Zahlungsart --}}
            @php
                $paidTotal = max(1, array_sum(array_column($methods, 'count')));
                $methodColors = ['transfer' => 'bg-sky-500', 'sepa' => 'bg-violet-500', 'manual' => 'bg-slate-400'];
            @endphp
            <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <h3 class="font-semibold text-slate-900">Zahlungsart {{ $year->year }}</h3>
                <p class="mt-1 text-sm text-slate-500">Wie die bezahlten Beiträge eingegangen sind.</p>

                <ul class="mt-4 space-y-3">
                    @foreach($methods as $method => $data)
                        <li>
                            <div class="flex items-baseline justify-between gap-3 text-sm">
                                <span class="text-slate-700">{{ $data['label'] }}</span>
                                <span class="whitespace-nowrap font-medium text-slate-900">{{ $data['count'] }} · {{ $money($data['amount']) }}</span>
                            </div>
                            <div class="mt-1 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full {{ $methodColors[$method] }}" style="width: {{ round($data['count'] / $paidTotal * 100) }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Mahnwesen --}}
            @php
                $paidCount = max(1, array_sum($reminders['paidAfter']));
            @endphp
            <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <h3 class="font-semibold text-slate-900">Erinnerungen {{ $year->year }}</h3>
                <p class="mt-1 text-sm text-slate-500">Wann bezahlt wurde – gezählt wird die letzte Erinnerung vor der Zahlung.</p>

                <ul class="mt-4 space-y-3">
                    @foreach($reminders['paidAfter'] as $level => $count)
                        <li>
                            <div class="flex items-baseline justify-between gap-3 text-sm">
                                <span class="text-slate-700">{{ $level === 0 ? 'Ohne Erinnerung bezahlt' : 'Nach der '.$level.'. Erinnerung bezahlt' }}</span>
                                <span class="font-medium text-slate-900">{{ $count }}</span>
                            </div>
                            <div class="mt-1 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div @class(['h-full rounded-full', 'bg-emerald-500' => $level === 0, 'bg-amber-400' => $level === 1, 'bg-orange-500' => $level === 2, 'bg-red-500' => $level >= 3]) style="width: {{ round($count / $paidCount * 100) }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                @if(array_sum($reminders['openAfter']) > 0)
                    <div class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">
                        <span class="font-medium">Trotz Erinnerung noch offen:</span>
                        {{ collect($reminders['openAfter'])->filter()->map(fn ($count, $level) => $count.' nach der '.$level.'.')->implode(', ') }}
                    </div>
                @endif
            </section>

        </div>
    @endif

</div>
