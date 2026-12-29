{{--
    Straße mit Adresssuche, PLZ, Ort und Land. Gehört zu App\Livewire\Concerns\EditsPostalAddress.
    ownAddress: Die Person trägt ihre eigene Adresse ein (Vorschläge des Browsers erlaubt).
--}}
<div class="grid gap-4 sm:grid-cols-3">
    <div
        class="relative sm:col-span-3"
        x-data="{ open: false }"
        @focusin="open = true"
        @focusout="if (! $el.contains($event.relatedTarget)) open = false"
        @keydown.escape="open = false"
        @keydown.down.prevent="$focus.next()"
        @keydown.up.prevent="$focus.previous()"
    >
        <label for="address-street" class="mb-1 block text-sm font-medium text-slate-700">
            Straße und Hausnummer
            @if($addressOptional ?? false)<span class="font-normal text-slate-400">(optional)</span>@endif
        </label>
        <input
            id="address-street"
            type="text"
            wire:model.live.debounce.300ms="street"
            x-ref="street"
            @input="open = true"
            @if($country === \App\Services\PostcodeDirectory::AUSTRIA) placeholder="Adresse suchen, z. B. Dorfstraße 12" @endif
            autocomplete="{{ ($ownAddress ?? false) ? 'address-line1' : 'off' }}"
            spellcheck="false"
            class="w-full rounded-lg border border-slate-300 px-3 py-2"
        >
        @error('street') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror

        @if($this->addressChoices !== [])
            <div x-show="open" x-cloak class="absolute inset-x-0 top-full z-20 mt-1 rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
                @foreach($this->addressChoices as $choice)
                    <button
                        type="button"
                        wire:key="address-{{ implode('-', $choice) }}"
                        wire:click="chooseAddress(@js($choice['street']), @js($choice['zip']), @js($choice['city']))"
                        @mousedown.prevent
                        @click="open = false; $refs.street.focus()"
                        class="block w-full px-3 py-2 text-left text-sm hover:bg-slate-50 focus:bg-slate-100 focus:outline-none"
                    >
                        <span class="font-medium text-slate-900">{{ $choice['street'] }}</span><span class="text-slate-500">, {{ $choice['zip'] }} {{ $choice['city'] }}@if($choice['detail']) ({{ $choice['detail'] }})@endif</span>
                    </button>
                @endforeach
                <p class="border-t border-slate-100 px-3 pt-1.5 text-xs text-slate-400">
                    @if(count($this->addressChoices) === \App\Services\AddressDirectory::MAX_RESULTS)
                        Nicht dabei? Ort dazuschreiben, z. B. „Dorfstraße 12, Wörgl“.<br>
                    @endif
                    {{ app(\App\Services\AddressDirectory::class)->attribution() }}
                </p>
            </div>
        @endif
    </div>

    <div>
        <label for="address-zip" class="mb-1 block text-sm font-medium text-slate-700">PLZ</label>
        <input id="address-zip" type="text" @if($country !== 'other') inputmode="numeric" @endif wire:model.live.blur="zip" autocomplete="postal-code" class="w-full rounded-lg border border-slate-300 px-3 py-2">
        @error('zip') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="address-city" class="mb-1 block text-sm font-medium text-slate-700">Ort</label>
        <input id="address-city" type="text" wire:model="city" autocomplete="address-level2" class="w-full rounded-lg border border-slate-300 px-3 py-2">
        @error('city') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    @if($this->placeChoices !== [])
        <div class="sm:col-span-3">
            <p class="mb-2 text-xs text-slate-500">Zu dieser Postleitzahl gibt es mehrere Orte. Bitte auswählen oder selbst eintippen.</p>
            <div class="flex max-h-40 flex-wrap gap-2 overflow-y-auto">
                @foreach($this->placeChoices as $index => $place)
                    <button
                        type="button"
                        wire:key="place-{{ $zip }}-{{ $index }}"
                        wire:click="choosePlace({{ $index }})"
                        class="rounded-lg border px-3 py-1.5 text-sm {{ $city === $place ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 text-slate-700 hover:bg-slate-50' }}"
                    >{{ $place }}</button>
                @endforeach
            </div>
        </div>
    @endif

    <div>
        <label for="address-country" class="mb-1 block text-sm font-medium text-slate-700">Land</label>
        <select id="address-country" wire:model.live="country" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <option value="{{ \App\Services\PostcodeDirectory::AUSTRIA }}">Österreich</option>
            <option value="{{ \App\Services\PostcodeDirectory::GERMANY }}">Deutschland</option>
            <option value="other">Anderes Land …</option>
        </select>
        @error('country') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    @if($country === 'other')
        <div class="sm:col-span-2">
            <label for="address-other-country" class="mb-1 block text-sm font-medium text-slate-700">Name des Landes</label>
            <input id="address-other-country" type="text" wire:model="otherCountry" maxlength="60" placeholder="z. B. Schweiz" autocomplete="country-name" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            @error('otherCountry') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
    @endif
</div>
