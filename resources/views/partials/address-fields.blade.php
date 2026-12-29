{{-- PLZ, Ort und Land. Gehört zu App\Livewire\Concerns\EditsPostalAddress. --}}
<div class="grid gap-4 sm:grid-cols-3">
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
