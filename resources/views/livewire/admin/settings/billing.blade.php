<div class="space-y-6">

    @include('partials.flash-messages')

    @include('partials.admin-settings-nav')

    <div>
        <h2 class="text-2xl font-bold tracking-tight">Paket &amp; Bezahlung</h2>
        <p class="mt-1 text-sm text-slate-500">
            Aktuell gilt das Paket <strong>{{ $tenant->effectivePlan()->label() }}</strong>@if($tenant->isOnTrial()) (Testphase bis {{ $tenant->trial_ends_at->format('d.m.Y') }}, danach {{ $tenant->plan->label() }})@endif.
        </p>
    </div>

    @if($lockedReason)
        <div class="max-w-4xl rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ $lockedReason }}</div>
    @endif

    @if($result === 'ok' && ! $subscription)
        <div wire:poll.3s class="max-w-4xl rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
            Danke für die Buchung! Die Bestätigung des Zahlungsanbieters ist unterwegs. Diese Seite aktualisiert sich von selbst.
        </div>
    @elseif($result === 'ok')
        <div class="max-w-4xl rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
            Danke für die Buchung! Euer Paket ist aktiv.
        </div>
    @elseif($result === 'abgebrochen' && ! $subscription)
        <div class="max-w-4xl rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
            Die Buchung wurde abgebrochen. Es wurde nichts abgebucht.
        </div>
    @endif

    @if($subscription)
        <section class="max-w-2xl rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <h3 class="text-lg font-semibold">
                Paket {{ $subscription->plan?->label() ?? $tenant->plan->label() }}
                @if($subscription->billing_interval)
                    <span class="font-normal text-slate-500">– {{ $subscription->billing_interval->label() }}</span>
                @endif
            </h3>

            <p class="mt-2 text-sm text-slate-600">
                @if($tenant->payment_failed_at)
                    <span class="text-red-700">
                        Die Abbuchung ist fehlgeschlagen. Bitte prüft bis <strong>{{ $tenant->paymentGraceEndsAt()->format('d.m.Y') }}</strong> eure Zahlungsart. Danach gilt das kostenlose Paket Starter, eure Daten bleiben erhalten.
                    </span>
                @elseif($subscription->ends_at)
                    Gekündigt. Das Paket läuft noch bis <strong>{{ $subscription->ends_at->format('d.m.Y') }}</strong>, danach gilt das kostenlose Paket Starter.
                @elseif($subscription->nextPaymentAt())
                    Nächste Abbuchung am <strong>{{ $subscription->nextPaymentAt()->format('d.m.Y') }}</strong>.
                @endif
            </p>

            @unless($lockedReason)
                <button type="button" wire:click="manage" wire:loading.attr="disabled" class="mt-4 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-60">
                    Zahlungsart, Paketwechsel, Kündigung
                </button>
                <p class="mt-2 text-xs text-slate-500">
                    Ein größeres Paket gilt sofort und wird anteilig verrechnet. Ein kleineres Paket und eine Kündigung gelten ab dem Ende der bezahlten Laufzeit.
                </p>
            @endunless
        </section>
    @elseif($result !== 'ok')
        <form wire:submit="book" class="max-w-4xl space-y-5">
            <fieldset>
                <legend class="sr-only">Abrechnung</legend>
                <div class="inline-flex rounded-lg border border-slate-300 bg-white p-1 text-sm">
                    @foreach(\App\Enums\BillingInterval::cases() as $intervalCase)
                        <label class="cursor-pointer rounded-md px-4 py-1.5 font-medium text-slate-600 has-[:checked]:bg-slate-900 has-[:checked]:text-white has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-slate-400">
                            <input type="radio" wire:model.live="interval" value="{{ $intervalCase->value }}" class="sr-only">
                            {{ ucfirst($intervalCase->label()) }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <fieldset>
                <legend class="sr-only">Paket</legend>
                <div class="grid gap-3 md:grid-cols-3">
                    @foreach($plans as $offer)
                        <label wire:key="plan-{{ $offer['plan']->value }}" class="flex cursor-pointer flex-col rounded-xl border border-slate-200 bg-white p-4 shadow-sm has-[:checked]:border-slate-900 has-[:checked]:ring-1 has-[:checked]:ring-slate-900">
                            <span class="flex items-center gap-2 font-semibold">
                                <input type="radio" wire:model="plan" value="{{ $offer['plan']->value }}" class="border-slate-300 text-slate-900">
                                {{ $offer['plan']->label() }}
                            </span>
                            <span class="mt-2 text-2xl font-bold">{{ \App\Models\BillingPayment::euro($offer['net']) }}</span>
                            <span class="text-xs text-slate-500">
                                {{ $interval === 'yearly' ? 'pro Jahr' : 'pro Monat' }}, zzgl. {{ $taxPercent }} % USt.
                            </span>
                            <span class="mt-3 text-sm text-slate-600">
                                {{ $offer['memberLimit'] === null ? 'Unbegrenzt viele' : 'Bis '.$offer['memberLimit'] }} aktive Mitglieder<br>
                                {{ $offer['staffLimit'] === null ? 'Unbegrenzt viele' : 'Bis '.$offer['staffLimit'] }} Vorstandszugänge
                            </span>
                            @if($offer['tooSmall'])
                                <span class="mt-2 text-xs font-medium text-amber-700">
                                    Zu klein für euren aktuellen Stand ({{ $members }} aktive Mitglieder). Es bleibt alles erhalten, neue könnt ihr aber nicht anlegen.
                                </span>
                            @endif
                        </label>
                    @endforeach
                </div>
                @error('plan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </fieldset>

            <p class="text-sm text-slate-600">
                Mehr Mitglieder oder ein Verband?
                <a href="{{ config('tenancy.website_url') }}/#preise" target="_blank" rel="noopener" class="underline">Angebot anfragen</a>
            </p>

            <div>
                <label class="flex items-start gap-2 text-sm text-slate-700">
                    <input type="checkbox" wire:model="isAustrianClub" class="mt-0.5 rounded border-slate-300">
                    Unser Verein hat seinen Sitz in Österreich.
                </label>
                @error('isAustrianClub') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <button type="submit" wire:loading.attr="disabled" @disabled($lockedReason) class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-60">
                    Weiter zur Bezahlung
                </button>
                <p class="mt-2 text-xs text-slate-500">
                    @if($firstPaymentAt)
                        Die Testphase läuft weiter, abgebucht wird erst am {{ $firstPaymentAt->format('d.m.Y') }}.
                    @else
                        Der erste Betrag wird sofort abgebucht.
                    @endif
                    Das Paket verlängert sich {{ $interval === 'yearly' ? 'jährlich' : 'monatlich' }}, bis ihr kündigt. Bezahlt wird beim Zahlungsanbieter Stripe; VEMA speichert keine Karten- oder Kontodaten. Die Rechnung kommt per E-Mail.
                </p>
            </div>
        </form>
    @endif

    <p class="max-w-4xl text-sm text-slate-600">
        Verbraucher können ein online gebuchtes Paket binnen 14 Tagen ohne Angabe von Gründen widerrufen:
        <a href="{{ route('central.withdrawal', ['verein' => $tenant->host()]) }}" target="_blank" rel="noopener" class="font-semibold text-slate-900 underline">Vertrag widerrufen</a>
    </p>
</div>
