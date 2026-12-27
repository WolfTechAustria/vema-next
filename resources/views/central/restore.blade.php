@component('layouts.central', ['title' => 'Verein wiederherstellen | VEMA'])
    <div class="mx-auto w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white px-6 py-8 text-center shadow-xl sm:px-8">

        <h1 class="text-2xl font-bold tracking-tight text-slate-900">
            {{ $tenant->name }}
        </h1>

        <p class="mt-3 text-sm text-slate-600">
            Euer Verein wird am <span class="font-medium text-slate-900">{{ $tenant->deletion_due_at->format('d.m.Y') }}</span>
            endgültig gelöscht. Bis dahin könnt ihr ihn mit allen Daten wiederherstellen.
        </p>

        <form method="POST" action="{{ route('central.restore.store', ['token' => $token]) }}" class="mt-6">
            @csrf

            <button
                type="submit"
                class="flex w-full items-center justify-center rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800"
            >
                Verein wiederherstellen
            </button>
        </form>

    </div>
@endcomponent
