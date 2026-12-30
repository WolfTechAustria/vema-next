<div class="mx-auto w-full max-w-md">

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">

        {{-- Kopf --}}
        <div class="border-b border-slate-200 px-8 py-8 text-center">

            @php
                $clubLogoUrl = app(\App\Services\ClubBranding::class)->logoUrl();
            @endphp

            @if($clubLogoUrl)
                <img
                    src="{{ $clubLogoUrl }}"
                    alt="VEMA"
                    class="mx-auto mb-5 max-h-50 w-auto"
                >
            @endif

            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                Mitgliederbereich
            </h1>

            <p class="mt-2 text-sm text-slate-500">
                Melde dich mit deiner beim Verein hinterlegten E-Mail-Adresse an.
            </p>

        </div>


        @if(session('error'))
            <div class="mx-6 mt-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 sm:mx-8" role="alert">
                {{ session('error') }}
            </div>
        @endif

        {{-- Code aus der E-Mail --}}
        @if($codeEmail !== null)
        <form
            wire:key="member-login-code"
            wire:submit="loginWithCode"
            novalidate
            class="px-6 py-7 sm:px-8"
        >
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                {{ $statusMessage ?? 'Wir haben dir eine E-Mail mit Link und Code geschickt.' }}
                <span class="mt-1 block text-xs text-emerald-700">
                    Beides ist 30 Minuten gültig. Bitte auch den Spam-Ordner prüfen.
                </span>
            </div>

            <label for="member-code" class="mt-5 mb-1.5 block text-sm font-medium text-slate-700">
                Code aus der E-Mail
            </label>

            <input
                id="member-code"
                type="text"
                wire:model="code"
                inputmode="numeric"
                autocomplete="one-time-code"
                maxlength="7"
                placeholder="123456"
                autofocus
                @error('code')
                    aria-invalid="true"
                    aria-describedby="member-code-error"
                @enderror
                class="w-full rounded-lg border bg-white px-3 py-2.5 text-center text-xl tracking-widest text-slate-900 outline-none transition focus:ring-2
                {{ $errors->has('code')
                    ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                    : 'border-slate-300 focus:border-slate-500 focus:ring-slate-200' }}"
            >

            @error('code')
                <p id="member-code-error" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
            @enderror

            <p class="mt-1.5 text-xs text-slate-500">
                Nutzt du VEMA vom Home-Bildschirm, gib hier den Code ein. Im Browser kannst du auch einfach den Link antippen.
            </p>

            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="loginWithCode"
                class="mt-5 w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
            >
                Anmelden
            </button>

            <button
                type="button"
                wire:click="startOver"
                class="mt-4 w-full text-center text-xs font-medium text-slate-500 hover:text-slate-800"
            >
                Neue E-Mail anfordern oder andere Adresse verwenden
            </button>
        </form>
        @else

        {{-- Login --}}
        <form
            wire:key="member-login-email"
            wire:submit="requestLoginLink"
            novalidate
            class="px-6 py-7 sm:px-8"
        >

            <div>

                <label
                    for="member-email"
                    class="mb-1.5 block text-sm font-medium text-slate-700"
                >
                    E-Mail-Adresse
                </label>

                <input
                    id="member-email"
                    type="email"
                    inputmode="email"
                    wire:model.live.blur="email"
                    autocomplete="email"
                    autocapitalize="none"
                    spellcheck="false"
                    placeholder="name@beispiel.at"
                    autofocus
                    @error('email')
                        aria-invalid="true"
                        aria-describedby="member-email-error"
                    @enderror
                    class="w-full rounded-lg border bg-white px-3 py-2.5 text-base text-slate-900 outline-none transition focus:ring-2
                    {{ $errors->has('email')
                        ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                        : 'border-slate-300 focus:border-slate-500 focus:ring-slate-200' }}"
                >

                @error('email')
                <p id="member-email-error" class="mt-1.5 text-sm text-red-600">
                    {{ $message }}
                </p>
                @enderror

            </div>


            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="requestLoginLink"
                class="mt-5 flex w-full items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
            >

                <svg
                    wire:loading
                    wire:target="requestLoginLink"
                    class="h-4 w-4 animate-spin"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                >
                    <circle
                        class="opacity-25"
                        cx="12"
                        cy="12"
                        r="10"
                        stroke="currentColor"
                        stroke-width="4"
                    ></circle>

                    <path
                        class="opacity-75"
                        fill="currentColor"
                        d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                    ></path>
                </svg>

                <span
                    wire:loading.remove
                    wire:target="requestLoginLink"
                >
                    Anmeldung per E-Mail anfordern
                </span>

                <span
                    wire:loading
                    wire:target="requestLoginLink"
                >
                    E-Mail wird versendet …
                </span>

            </button>


        </form>
        @endif


        {{-- Interner Zugang --}}
        <div class="border-t border-slate-200 bg-slate-50 px-8 py-6 text-center">

            <div class="text-sm font-medium text-slate-700">
                Vereinsverwaltung?
            </div>

            <p class="mt-1 text-xs text-slate-500">
                Interne Benutzer melden sich mit Benutzername und Passwort an.
            </p>

            <a
                href="{{ url('/login') }}"
                class="mt-4 inline-flex w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
            >
                Zum internen Login
            </a>

        </div>

    </div>


    <div class="mt-5 text-center text-xs text-slate-400">
        VEMA · Vereinsmanagement
    </div>

</div>
