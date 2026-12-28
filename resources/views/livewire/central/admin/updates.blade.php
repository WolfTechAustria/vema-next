@php
    use App\Enums\PlatformUpdateStatus;
    use App\Models\PlatformUpdate;

    $activePeople = $activeClubs->sum(fn ($club) => $club['staff'] + $club['members']);
    $failed = $installation && ($installation->status === PlatformUpdateStatus::Failed || $installation->isStale());
    // Nach einem Update gilt das ältere Suchergebnis nicht mehr.
    $checkIsCurrent = $lastCheck?->status === PlatformUpdateStatus::Succeeded
        && ! ($installation?->finished_at?->greaterThan($lastCheck->finished_at));
@endphp

<div class="space-y-5" wire:poll.10s @if($current) data-update-page @endif>

    @include('partials.flash-messages')

    <div>
        <h1 class="text-2xl font-bold tracking-tight">Updates</h1>
        <p class="mt-1 text-sm text-slate-500">
            VEMA spielt den neuesten Stand selbst ein. Den Auftrag führt der Cronjob innerhalb einer Minute aus.
        </p>
    </div>

    @if($inMaintenance)
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900">
            <strong>Der Wartungsmodus ist aktiv.</strong> Alle Vereine sehen gerade die Wartungsseite.
        </div>
    @endif


    {{-- Laufender oder wartender Auftrag --}}
    @if($current)
        <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    @if($current->status === PlatformUpdateStatus::Running)
                        <strong>{{ $current->kind === PlatformUpdate::CHECK ? 'Es wird nach Updates gesucht …' : 'Das Update läuft …' }}</strong>
                    @elseif($current->scheduled_for->isFuture())
                        <strong>Update geplant für {{ $current->scheduled_for->format('d.m.Y, H:i') }} Uhr.</strong>
                        Angemeldete sehen den Hinweis ab {{ $current->scheduled_for->copy()->subMinutes(config('updates.announce_minutes'))->format('H:i') }} Uhr.
                    @else
                        <strong>Der Auftrag startet innerhalb einer Minute.</strong>
                    @endif
                </div>

                @if($current->status === PlatformUpdateStatus::Pending)
                    <button type="button" wire:click="cancel({{ $current->id }})" class="rounded-lg border border-blue-300 bg-white px-3 py-1.5 font-medium hover:bg-blue-100">
                        Abbrechen
                    </button>
                @endif
            </div>

            @if($current->status === PlatformUpdateStatus::Pending && $current->scheduled_for->lessThan(now()->subMinutes(3)))
                <p class="mt-2 font-medium text-red-700">
                    Der Cronjob hat sich noch nicht gemeldet. Bitte in Plesk unter „Geplante Aufgaben“ prüfen, ob „artisan schedule:run“ jede Minute läuft.
                </p>
            @endif
        </div>
    @endif


    {{-- Fehlgeschlagen --}}
    @if($failed && ! $current)
        <div class="space-y-3 rounded-xl border border-red-200 bg-white p-4 text-sm shadow-sm">
            <h2 class="font-semibold text-red-800">Das letzte Update ist fehlgeschlagen</h2>

            <p class="whitespace-pre-line break-words text-slate-700">{{ $installation->error ?? 'Der Vorgang wurde vom Server abgebrochen.' }}</p>

            <p class="text-slate-500">
                @if($inMaintenance)
                    Die Wartungsseite bleibt an, bis das Update gelingt oder du sie von Hand beendest.
                @else
                    VEMA läuft weiter.
                @endif
            </p>

            <div class="flex flex-wrap items-end gap-3">
                @include('livewire.central.admin.partials.update-password', ['id' => 'retry-password'])

                <button type="button" wire:click="retry" class="rounded-lg bg-slate-900 px-4 py-2 font-semibold text-white hover:bg-slate-800">
                    Nochmals versuchen
                </button>

                @if($inMaintenance)
                    <button
                        type="button"
                        wire:click="endMaintenance"
                        wire:confirm="Wartungsmodus wirklich beenden? VEMA könnte in einem halbfertigen Stand sein."
                        class="rounded-lg border border-red-300 bg-white px-4 py-2 font-medium text-red-700 hover:bg-red-50"
                    >
                        Wartungsmodus beenden
                    </button>
                @endif
            </div>
        </div>
    @endif


    <div class="grid gap-5 lg:grid-cols-2">

        {{-- Gerade aktiv --}}
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-semibold">Gerade aktiv</h2>
            <p class="mt-1 text-xs text-slate-500">Letzte {{ config('updates.active_minutes') }} Minuten</p>

            <p class="mt-3 text-3xl font-bold {{ $activePeople > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                {{ $activePeople }} <span class="text-sm font-medium text-slate-500">{{ $activePeople === 1 ? 'Person' : 'Personen' }}</span>
            </p>

            @if($activeClubs->isNotEmpty())
                <ul class="mt-3 max-h-56 divide-y divide-slate-100 overflow-y-auto text-sm">
                    @foreach($activeClubs as $club)
                        <li class="flex justify-between gap-3 py-2">
                            <span class="min-w-0 truncate">{{ $club['club'] }}</span>
                            <span class="shrink-0 text-slate-500">
                                {{ $club['staff'] }} intern · {{ $club['members'] }} Mitglieder · {{ $club['last_seen_at']->format('H:i') }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-2 text-sm text-slate-500">Gerade arbeitet niemand mit VEMA.</p>
            @endif
        </section>


        {{-- Neuer Stand --}}
        <section class="rounded-xl border border-slate-200 bg-white p-5 text-sm shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <h2 class="text-base font-semibold">Neue Version</h2>

                <button type="button" wire:click="check" @disabled($current !== null) class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50">
                    Nach Updates suchen
                </button>
            </div>

            @if($lastCheck?->status === PlatformUpdateStatus::Failed)
                <p class="mt-3 whitespace-pre-line break-words text-red-700">{{ $lastCheck->error }}</p>
            @elseif($checkIsCurrent)
                <p class="mt-3 text-slate-500">
                    Installiert: {{ $lastCheck->details['installed'] }} · geprüft {{ $lastCheck->finished_at->format('d.m.Y H:i') }}
                </p>

                @if($lastCheck->details['commits'] === [])
                    <p class="mt-2 font-medium text-emerald-700">VEMA ist auf dem neuesten Stand.</p>
                @else
                    <p class="mt-2 font-medium">{{ count($lastCheck->details['commits']) === 1 ? '1 neue Änderung' : count($lastCheck->details['commits']).' neue Änderungen' }}:</p>
                    <ul class="mt-1 max-h-40 list-disc space-y-1 overflow-y-auto pl-5 text-slate-600">
                        @foreach($lastCheck->details['commits'] as $commit)
                            <li>{{ $commit }}</li>
                        @endforeach
                    </ul>

                    @if($lastCheck->details['has_migrations'])
                        <p class="mt-3 rounded-lg bg-amber-50 p-3 text-amber-900">
                            Dieses Update ändert die Datenbanken. Bitte vorher in Plesk ein Backup erstellen.
                        </p>
                    @endif
                @endif

                @if($lastCheck->details['local_changes'] !== [])
                    <p class="mt-3 text-xs text-slate-500">
                        Auf dem Server geänderte Dateien: {{ implode(', ', $lastCheck->details['local_changes']) }}
                    </p>
                @endif
            @else
                <p class="mt-3 text-slate-500">Noch nicht geprüft.</p>
            @endif
        </section>
    </div>


    {{-- Einspielen --}}
    @if(! $current && ! ($failed && $inMaintenance))
        <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 text-sm shadow-sm">
            <div>
                <h2 class="text-base font-semibold">Update einspielen</h2>
                <p class="mt-1 text-slate-500">
                    Während des Updates sehen alle kurz die Wartungsseite. Zwischen 3:30 und 4:30 Uhr und zwischen 6:30 und 8:15 Uhr
                    laufen automatische Aufgaben, bitte diese Zeiten meiden.
                </p>
            </div>

            <fieldset class="space-y-2">
                <label class="flex items-center gap-2"><input type="radio" wire:model.live="when" value="soon"> In 10 Minuten (Angemeldete werden sofort gewarnt)</label>
                <label class="flex items-center gap-2"><input type="radio" wire:model.live="when" value="time"> Zu einem bestimmten Zeitpunkt</label>
                <label class="flex items-center gap-2"><input type="radio" wire:model.live="when" value="now"> Sofort, ohne Vorwarnung</label>
            </fieldset>

            @if($when === 'time')
                <div>
                    <input type="datetime-local" wire:model="time" aria-label="Zeitpunkt" class="rounded-lg border border-slate-300 px-3 py-2">
                    @error('time')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            @endif

            <div class="flex flex-wrap items-end gap-3">
                @include('livewire.central.admin.partials.update-password', ['id' => 'install-password'])

                <button type="button" wire:click="install" class="rounded-lg bg-slate-900 px-4 py-2 font-semibold text-white hover:bg-slate-800">
                    {{ $when === 'now' ? 'Jetzt einspielen' : 'Update planen' }}
                </button>
            </div>
        </section>
    @endif


    {{-- Verlauf --}}
    @if($history->isNotEmpty())
        <section class="rounded-xl border border-slate-200 bg-white p-5 text-sm shadow-sm">
            <h2 class="text-base font-semibold">Verlauf</h2>

            <div class="mt-3 divide-y divide-slate-100">
                @foreach($history as $update)
                    @php($status = $update->isStale() ? PlatformUpdateStatus::Failed : $update->status)
                    <details wire:key="update-{{ $update->id }}" class="py-2" @if($update->is($current)) open @endif>
                        <summary class="cursor-pointer">
                            {{ $update->scheduled_for->format('d.m.Y H:i') }}
                            <span class="ml-2 rounded-full px-2 py-0.5 text-xs font-semibold {{ $status->badgeClasses() }}">{{ $status->label() }}</span>
                            @if($update->started_at && $update->finished_at)
                                <span class="ml-2 text-xs text-slate-500">{{ (int) $update->started_at->diffInSeconds($update->finished_at) }} Sekunden</span>
                            @endif
                        </summary>

                        <pre class="mt-2 max-h-96 overflow-auto whitespace-pre-wrap break-words rounded-lg bg-slate-900 p-3 text-xs text-slate-100">{{ $update->log ?: 'Kein Protokoll vorhanden.' }}</pre>
                    </details>
                @endforeach
            </div>
        </section>
    @endif

</div>
