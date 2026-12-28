@extends('emails.central.layout')

@section('title', match (true) {
    $subscription !== null => 'Euer Jahrespaket',
    str_starts_with($reminder, 'trial') => 'Eure Testphase',
    default => 'Eure Lizenz',
})

@section('content')
    <p style="margin:0 0 16px 0;">
        Hallo {{ $tenant->contact_name }},
    </p>

    @if($subscription)
        <p style="margin:0 0 16px 0;">
            das Jahrespaket <strong>{{ $subscription->plan?->label() ?? $tenant->plan->label() }}</strong> von <strong>{{ $tenant->name }}</strong> läuft bis
            <strong>{{ $subscription->current_period_end->format('d.m.Y') }}</strong>. Danach verlängert es sich automatisch um ein weiteres Jahr und der Betrag wird abgebucht. Habt ihr bereits einen Paketwechsel vorgemerkt, gilt ab dann das neue Paket.
        </p>

        <p style="margin:0 0 16px 0;">
            <strong>Ihr möchtet nicht verlängern?</strong> Dann kündigt bitte vor diesem Tag in VEMA unter „Einstellungen → Paket &amp; Bezahlung“. Danach geht es im kostenlosen Paket Starter weiter, eure Daten bleiben erhalten. Sonst müsst ihr nichts tun.
        </p>
    @elseif($reminder === 'trial-ended')
        <p style="margin:0 0 16px 0;">
            die kostenlose Testphase von <strong>{{ $tenant->name }}</strong> ist am
            {{ $tenant->trial_ends_at->format('d.m.Y') }} zu Ende gegangen. Ihr arbeitet jetzt im Paket
            <strong>{{ $tenant->plan->label() }}</strong> weiter — alle Daten bleiben erhalten.
        </p>

        <p style="margin:0 0 16px 0;">
            Funktionen außerhalb dieses Pakets sind ausgeblendet.
            @if($tenant->plan->memberLimit())
                Es können bis zu {{ $tenant->plan->memberLimit() }} aktive Mitglieder verwaltet werden.
            @endif
            Mit einem größeren Paket ist alles sofort wieder verfügbar.
        </p>
    @elseif(str_starts_with($reminder, 'trial'))
        <p style="margin:0 0 16px 0;">
            die kostenlose Testphase von <strong>{{ $tenant->name }}</strong> endet am
            <strong>{{ $tenant->trial_ends_at->format('d.m.Y') }}</strong>. Danach geht es automatisch im Paket
            <strong>{{ $tenant->plan->label() }}</strong> weiter — ohne Kosten, eure Daten bleiben erhalten.
        </p>

        <p style="margin:0 0 16px 0;">
            Wenn ihr weiterhin alle Funktionen nutzen wollt, antwortet einfach auf diese E-Mail oder bucht ein Paket.
        </p>
    @else
        <p style="margin:0 0 16px 0;">
            die Lizenz von <strong>{{ $tenant->name }}</strong> ist gültig bis
            <strong>{{ $tenant->license_valid_until->format('d.m.Y') }}</strong>. Damit ihr ohne Unterbrechung weiterarbeiten könnt,
            verlängert sie bitte rechtzeitig — antwortet dazu einfach auf diese E-Mail.
        </p>
    @endif

    @if($subscription)
        @include('emails.central.partials.button', ['url' => $tenant->billingUrl(), 'label' => 'Paket verwalten'])
    @elseif(app(\App\Services\Billing\PlanBilling::class)->isAvailable())
        @include('emails.central.partials.button', ['url' => $tenant->billingUrl(), 'label' => 'Paket buchen'])
    @else
        @include('emails.central.partials.button', ['url' => config('tenancy.website_url').'/#preise', 'label' => 'Pakete ansehen'])
    @endif

    <p style="margin:0; font-size:13px; color:#6b7280;">
        Zu eurem Verein: <a href="{{ $tenant->url() }}/login" style="color:#6b7280;">{{ $tenant->appHost() }}</a>
    </p>
@endsection
