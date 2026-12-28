<div>
    <label for="{{ $id }}" class="mb-1 block text-xs font-medium text-slate-600">Dein Passwort zur Bestätigung</label>
    <input id="{{ $id }}" type="password" wire:model="password" autocomplete="current-password" class="rounded-lg border border-slate-300 px-3 py-2">
    @error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
</div>
