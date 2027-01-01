<div class="space-y-5">

    <div>
        <h1 class="text-2xl font-bold tracking-tight">Probleme</h1>
        <p class="mt-1 text-sm text-slate-500">
            Fehlerseiten, fehlgeschlagene automatische Aufgaben und E-Mail-Probleme. Gleiche Probleme stehen in einer Zeile. Tritt ein erledigtes wieder auf, erscheint es neu. Einträge verschwinden nach {{ \App\Models\PlatformProblem::KEEP_DAYS }} Tagen.
        </p>
    </div>

    <div class="space-y-3">
        @forelse($problems as $problem)
            <article
                wire:key="problem-{{ $problem->id }}"
                @class(['rounded-xl border border-slate-200 bg-white p-4 shadow-sm', 'opacity-60' => $problem->resolved_at])
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span @class([
                                'rounded-full px-2 py-0.5 font-medium',
                                'bg-red-100 text-red-800' => $problem->kind === \App\Enums\ProblemKind::Page,
                                'bg-amber-100 text-amber-800' => $problem->kind !== \App\Enums\ProblemKind::Page,
                            ])>{{ $problem->kind->label() }}</span>

                            @if($problem->tenant)
                                <a href="{{ route('central.admin.tenants.show', $problem->tenant) }}" wire:navigate class="text-slate-600 underline">{{ $problem->tenant->name }}</a>
                            @else
                                <span class="text-slate-500">Plattform</span>
                            @endif

                            @if($problem->club_hint)
                                <span class="text-slate-500">· der Verein sieht dazu einen Hinweis</span>
                            @endif
                        </div>

                        <h2 class="mt-1 break-words font-semibold">{{ $problem->title }}</h2>

                        <p class="mt-1 text-sm text-slate-500">
                            @if($problem->occurrences > 1)
                                {{ $problem->occurrences }}-mal seit {{ $problem->first_seen_at->format('d.m.Y H:i') }}, zuletzt {{ $problem->last_seen_at->format('d.m.Y H:i') }}
                            @else
                                {{ $problem->last_seen_at->format('d.m.Y H:i') }}
                            @endif
                        </p>
                    </div>

                    <button type="button" wire:click="toggleResolved({{ $problem->id }})" class="shrink-0 rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        {{ $problem->resolved_at ? 'Wieder öffnen' : 'Erledigt' }}
                    </button>
                </div>

                @if($problem->details)
                    <details class="mt-3 text-sm">
                        <summary class="cursor-pointer text-slate-600">Technische Meldung</summary>
                        <pre class="mt-2 overflow-x-auto whitespace-pre-wrap break-words rounded-lg bg-slate-50 p-3 text-xs text-slate-700">{{ $problem->details }}</pre>
                    </details>
                @endif
            </article>
        @empty
            <p class="rounded-xl border border-slate-200 bg-white px-4 py-8 text-center text-sm text-slate-500 shadow-sm">✓ Keine Probleme aufgezeichnet.</p>
        @endforelse
    </div>

    {{ $problems->links() }}

</div>
