<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>VEMA Login</title>

    @include('partials.favicon')
    @include('partials.pwa-head', ['forMembers' => false])

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])
</head>

<body class="flex min-h-screen items-center justify-center bg-slate-100 px-4">

<div class="w-full max-w-md">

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
            @else
                <p class="mb-5 text-2xl font-bold tracking-tight text-slate-900">
                    {{ \App\Models\Setting::current()->name }}
                </p>
            @endif


        </div>


        {{-- Login --}}
        <div class="px-8 py-7">

            @if(session('success'))
                <div class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            <form
                id="login-form"
                method="POST"
                action="/login"
                class="space-y-5"
            >
                @csrf


                <div>

                    <label
                        for="username"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Benutzername oder E-Mail
                    </label>

                    <input
                        id="username"
                        type="text"
                        name="username"
                        value="{{ old('username') }}"
                        autocomplete="username"
                        autocapitalize="none"
                        spellcheck="false"
                        required
                        @if(!old('username')) autofocus @endif
                        @error('username') aria-invalid="true" @enderror
                        class="w-full rounded-lg border bg-white px-3 py-2.5 text-base text-slate-900 outline-none transition focus:ring-2
                        {{ $errors->has('username')
                            ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                            : 'border-slate-300 focus:border-slate-500 focus:ring-slate-200' }}"
                    >

                </div>


                <div>

                    <div class="mb-1.5 flex items-center justify-between">
                        <label
                            for="password"
                            class="block text-sm font-medium text-slate-700"
                        >
                            Passwort
                        </label>

                        <a
                            href="{{ route('password.request') }}"
                            class="text-xs font-medium text-slate-500 hover:text-slate-800"
                        >
                            Passwort vergessen?
                        </a>
                    </div>

                    <input
                        id="password"
                        type="password"
                        name="password"
                        autocomplete="current-password"
                        required
                        @if(old('username')) autofocus @endif
                        @error('password') aria-invalid="true" @enderror
                        class="w-full rounded-lg border bg-white px-3 py-2.5 text-base text-slate-900 outline-none transition focus:ring-2
                        {{ $errors->has('password')
                            ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                            : 'border-slate-300 focus:border-slate-500 focus:ring-slate-200' }}"
                    >

                </div>


                <label class="flex items-start gap-2 text-sm text-slate-700">
                    <input
                        type="checkbox"
                        name="remember"
                        value="1"
                        @checked(old('remember'))
                        class="mt-0.5 rounded border-slate-300"
                    >
                    <span>
                        Auf diesem Gerät angemeldet bleiben
                        <span class="block text-xs text-slate-500">Endet nach {{ $rememberDays }} Tagen ohne Nutzung. Nur auf eigenen Geräten verwenden.</span>
                    </span>
                </label>


                @if($errors->any())

                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>

                @endif


                <button
                    id="login-button"
                    type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <svg
                        id="login-spinner"
                        class="hidden h-4 w-4 animate-spin"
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

                    <span id="login-button-text">
                        Anmelden
                    </span>
                </button>

            </form>

        </div>


        {{-- Mitgliederzugang --}}
        @feature('member_portal')
            <div class="border-t border-slate-200 bg-slate-50 px-8 py-6">

                <div class="text-center">

                    <div class="text-sm font-medium text-slate-700">
                        Mitglied von {{ \App\Models\Setting::current()->name }}?
                    </div>

                    <p class="mt-1 text-xs text-slate-500">
                        Melde dich einfach mit deiner hinterlegten E-Mail-Adresse an.
                    </p>

                    <a
                        href="{{ route('member.login') }}"
                        class="mt-4 inline-flex w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
                    >
                        Zum Mitglieder-Login
                    </a>

                </div>

            </div>
        @endfeature

    </div>


    <div class="mt-5 text-center text-xs text-slate-400">
        VEMA · Vereinsmanagement
    </div>

</div>


<script>
    function resetLoginButton() {
        const button = document.getElementById('login-button');
        const spinner = document.getElementById('login-spinner');
        const text = document.getElementById('login-button-text');

        if (!button || !spinner || !text) {
            return;
        }

        button.disabled = false;

        spinner.classList.add('hidden');

        text.textContent = 'Anmelden';
    }

    function initLoginForm() {
        const form = document.getElementById('login-form');
        const button = document.getElementById('login-button');
        const spinner = document.getElementById('login-spinner');
        const text = document.getElementById('login-button-text');

        if (!form || !button || !spinner || !text) {
            return;
        }

        resetLoginButton();

        form.addEventListener('submit', () => {

            button.disabled = true;

            spinner.classList.remove('hidden');

            text.textContent = 'Anmeldung läuft …';
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initLoginForm();
    });

    window.addEventListener('pageshow', () => {
        resetLoginButton();
    });
</script>
</body>

</html>
