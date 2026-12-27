<div class="mx-auto w-full max-w-lg">

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">

        <div class="border-b border-slate-200 px-6 py-7 text-center sm:px-8">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                {{ $receivedAt ? 'Widerruf eingegangen' : 'Vertrag widerrufen' }}
            </h1>

            @unless($receivedAt)
                <p class="mt-2 text-sm text-slate-500">
                    Verbraucher können einen online geschlossenen Vertrag über ein VEMA-Paket binnen 14 Tagen ohne Angabe von Gründen widerrufen (Rücktritt vom Vertrag).
                </p>
            @endunless
        </div>

        @if($receivedAt)
            <div class="space-y-4 px-6 py-7 text-sm text-slate-700 sm:px-8" role="status">
                <p>Ihr Widerruf ist am <strong>{{ $receivedAt }} Uhr</strong> bei uns eingegangen.</p>

                @if($isConfirmationMailed)
                    <p>Eine Bestätigung mit Ihren Angaben haben wir an <strong>{{ $email }}</strong> geschickt.</p>
                @else
                    <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-amber-900">
                        Die Bestätigung per E-Mail konnte nicht verschickt werden. Ihr Widerruf ist trotzdem gespeichert. Bitte machen Sie ein Bildschirmfoto dieser Seite.
                    </p>
                @endif

                @include('livewire.central.partials.withdrawal-summary')

                <p>Wir prüfen den Widerruf und melden uns bei Ihnen.</p>
            </div>
        @elseif($isConfirming)
            <div class="space-y-5 px-6 py-7 text-sm text-slate-700 sm:px-8">
                <p>Hiermit widerrufe ich den folgenden Vertrag über die Nutzung von VEMA:</p>

                @include('livewire.central.partials.withdrawal-summary')

                @error('confirm')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror

                <div class="flex flex-wrap gap-3">
                    <button type="button" wire:click="confirm" wire:loading.attr="disabled" class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-60">
                        Widerruf bestätigen
                    </button>
                    <button type="button" wire:click="edit" wire:loading.attr="disabled" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60">
                        Angaben ändern
                    </button>
                </div>
            </div>
        @else
            <form wire:submit="review" novalidate class="space-y-5 px-6 py-7 sm:px-8">
                @foreach([
                    'name' => ['Ihr Name', 'text', 'name', ''],
                    'email' => ['E-Mail-Adresse für die Bestätigung', 'email', 'email', ''],
                    'club' => ['Verein (Name oder Adresse)', 'text', 'organization', 'z. B. musikverein.'.config('tenancy.tenant_domain')],
                ] as $field => [$label, $type, $autocomplete, $placeholder])
                    <div>
                        <label for="withdrawal-{{ $field }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }}</label>
                        <input
                            id="withdrawal-{{ $field }}"
                            type="{{ $type }}"
                            wire:model="{{ $field }}"
                            autocomplete="{{ $autocomplete }}"
                            placeholder="{{ $placeholder }}"
                            class="w-full rounded-lg border px-3 py-2.5 text-base {{ $errors->has($field) ? 'border-red-400' : 'border-slate-300' }}"
                        >
                        @error($field)
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <div>
                    <label for="withdrawal-contract" class="mb-1.5 block text-sm font-medium text-slate-700">Welchen Vertrag widerrufen Sie?</label>
                    <textarea
                        id="withdrawal-contract"
                        wire:model="contract"
                        rows="3"
                        placeholder="z. B. Paket Verein, jährlich, gebucht am {{ now()->format('d.m.Y') }}"
                        class="w-full rounded-lg border px-3 py-2.5 text-base {{ $errors->has('contract') ? 'border-red-400' : 'border-slate-300' }}"
                    ></textarea>
                    @error('contract')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" wire:loading.attr="disabled" class="flex w-full items-center justify-center rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-60">
                    Weiter zur Bestätigung
                </button>

                <p class="text-xs text-slate-500">
                    Im nächsten Schritt prüfen Sie Ihre Angaben, erst dann wird der Widerruf gesendet. Möchten Sie nur zum Ende der Laufzeit kündigen, geht das in VEMA unter „Einstellungen → Paket &amp; Bezahlung“.
                </p>
            </form>
        @endif

    </div>

</div>
