{{-- Versandstand eines Beitrags: Vorschreibung, Erinnerungen, nächste Erinnerung. --}}
@php
    $sentLetters = $entry->prescriptions->whereNotNull('sent_at');
    $prescription = $sentLetters->where('type', 'prescription')->sortByDesc('sent_at')->first();
    $reminders = $sentLetters->where('type', 'reminder');
    $lastReminder = $reminders->sortByDesc('sent_at')->first();
    $feeYear = $entry->year;
    $nextReminderDate = null;

    if ($entry->status === 'open' && $feeYear?->due_date && $prescription && $reminders->count() < $feeYear->max_reminders) {
        $nextReminderDate = $reminders->isEmpty()
            ? $feeYear->due_date->copy()->addDays($feeYear->first_reminder_after_days)
            : $lastReminder->sent_at->copy()->addDays($feeYear->reminder_interval_days);
    }
@endphp

<div class="flex flex-wrap items-center gap-1.5">
    @if($lastReminder)
        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">{{ $reminders->count() }}. Erinnerung {{ $lastReminder->sent_at->format('d.m.') }}</span>
    @elseif($prescription)
        <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-800">
            Vorschreibung {{ $prescription->sent_at->format('d.m.') }}{{ $prescription->delivery_method === 'post' ? ' · Post' : '' }}
        </span>
    @elseif($entry->status === 'open')
        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">Noch nicht versendet</span>
    @endif

    @if($entry->status === 'open' && $prescription)
        @if($entry->isReminderDue())
            <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-800">Erinnerung fällig</span>
        @elseif($feeYear && $reminders->count() >= $feeYear->max_reminders)
            <span class="text-xs text-slate-500">max. Erinnerungen erreicht</span>
        @elseif($nextReminderDate)
            <span class="text-xs text-slate-500">Erinnerung ab {{ $nextReminderDate->format('d.m.Y') }}</span>
        @endif
    @endif
</div>
