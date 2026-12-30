@extends('emails.central.layout')

@section('title', $reason === \App\Mail\Central\TenantPaymentMail::FAILED ? 'Abbuchung fehlgeschlagen' : 'Paket beendet')

@section('content')
    <p style="margin:0 0 16px 0;">
        Hallo {{ $tenant->contact_name }},
    </p>

    @if($reason === \App\Mail\Central\TenantPaymentMail::FAILED)
        <p style="margin:0 0 16px 0;">
            die Abbuchung für das VEMA-Paket <strong>{{ $tenant->plan->label() }}</strong> von <strong>{{ $tenant->name }}</strong> hat nicht funktioniert.
        </p>

        <p style="margin:0 0 16px 0;">
            Bitte prüft bis <strong>{{ $tenant->paymentGraceEndsAt()->format('d.m.Y') }}</strong> eure Zahlungsart. Bis dahin könnt ihr normal weiterarbeiten.
            Danach geht es im kostenlosen Paket Starter weiter. Eure Daten bleiben in jedem Fall erhalten.
        </p>

        @include('emails.central.partials.button', ['url' => $tenant->billingUrl(), 'label' => 'Zahlungsart prüfen'])
    @elseif($reason === \App\Mail\Central\TenantPaymentMail::ENDED_EARLY)
        <p style="margin:0 0 16px 0;">
            das VEMA-Paket @if($endedPlan)<strong>{{ $endedPlan->label() }}</strong> @endif von <strong>{{ $tenant->name }}</strong> wurde mit sofortiger Wirkung beendet und verlängert sich nicht mehr.
        </p>

        <p style="margin:0 0 16px 0;">
            @if($tenant->isOnTrial())
                Eure Testphase läuft noch bis <strong>{{ $tenant->trial_ends_at->format('d.m.Y') }}</strong> weiter. Danach arbeitet ihr im kostenlosen Paket <strong>{{ $tenant->plan->label() }}</strong>.
            @else
                Ihr arbeitet jetzt im kostenlosen Paket <strong>{{ $tenant->plan->label() }}</strong> weiter. Funktionen außerhalb dieses Pakets sind ausgeblendet.
            @endif
            Alle Daten bleiben erhalten. Sobald ihr wieder ein Paket bucht, ist alles sofort verfügbar.
        </p>

        @include('emails.central.partials.button', ['url' => $tenant->billingUrl(), 'label' => 'Paket ansehen'])
    @else
        <p style="margin:0 0 16px 0;">
            weil die Abbuchung nicht möglich war, wurde das Paket von <strong>{{ $tenant->name }}</strong> beendet.
            Ihr arbeitet jetzt im kostenlosen Paket <strong>{{ $tenant->plan->label() }}</strong> weiter. Alle Daten bleiben erhalten.
        </p>

        <p style="margin:0 0 16px 0;">
            Funktionen außerhalb dieses Pakets sind ausgeblendet. Sobald ihr wieder ein Paket bucht, ist alles sofort verfügbar.
        </p>

        @include('emails.central.partials.button', ['url' => $tenant->billingUrl(), 'label' => 'Paket buchen'])
    @endif
@endsection
