<div class="space-y-6">

    @include('partials.flash-messages')

    @include('partials.admin-settings-nav')

    <div>
        <h2 class="text-2xl font-bold tracking-tight">Verein löschen</h2>
        <p class="mt-1 text-sm text-slate-500">
            Ihr möchtet VEMA nicht mehr verwenden? Hier löscht ihr <strong>{{ $tenant->name }}</strong> mit allen Daten.
        </p>
    </div>

    @if($lockedReason)
        <div class="max-w-2xl rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ $lockedReason }}</div>
    @endif

    <section class="max-w-2xl rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
        <h3 class="text-lg font-semibold">Was passiert</h3>

        <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-600">
            <li><strong>Sofort:</strong> Der Zugang ist für alle gesperrt, auch der Mitgliederbereich und die Homepage.</li>
            <li><strong>{{ $graceDays }} Tage lang</strong> könnt ihr alles wiederherstellen. Den Link dazu bekommen die Kontaktadresse des Vereins und alle Admins per E-Mail.</li>
            <li><strong>Ab {{ $dueAt->format('d.m.Y') }}</strong> werden Mitglieder, Beiträge, Kassabuch, Rechnungen, Dokumente, Fotos und Homepage endgültig gelöscht. Danach kann auch der Support nichts mehr zurückholen.</li>
            @if($subscription)
                <li><strong>Euer Paket</strong> wird gekündigt und nicht mehr verlängert. Bereits bezahlte Zeit wird nicht erstattet.</li>
            @endif
            <li>Daten zu Rechnungen für euer VEMA-Paket müssen wir gesetzlich aufbewahren. In Sicherungskopien des Servers verschwinden eure Daten, sobald diese ablaufen.</li>
        </ul>

        <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <strong>Vorher sichern:</strong> Ladet alles herunter, was ihr noch braucht, z. B. Kassabuch, Belege, Rechnungen und die Mitgliederliste. Für die Buchhaltung gelten oft mehrjährige Aufbewahrungspflichten.
        </div>
    </section>

    @unless($lockedReason)
        <form
            wire:submit="deleteClub"
            wire:confirm="{{ $tenant->name }} wirklich löschen? Der Zugang wird sofort für alle gesperrt."
            class="max-w-2xl space-y-4 rounded-xl border border-red-200 bg-white p-4 shadow-sm sm:p-6"
        >
            <div>
                <label for="delete-confirmation" class="mb-1 block text-sm font-medium">Zur Bestätigung <strong>{{ $tenant->slug }}</strong> eingeben</label>
                <input id="delete-confirmation" type="text" wire:model="confirmation" autocomplete="off" autocapitalize="none" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('confirmation') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="delete-password" class="mb-1 block text-sm font-medium">Dein Passwort</label>
                <input id="delete-password" type="password" wire:model="password" autocomplete="current-password" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800 disabled:opacity-60">
                Verein löschen
            </button>
        </form>
    @endunless
</div>
