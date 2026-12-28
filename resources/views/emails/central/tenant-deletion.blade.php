@extends('emails.central.layout')

@section('title', $headline)

@section('content')
    <p style="margin:0 0 16px 0;">
        Hallo,
    </p>

    @if($step === \App\Mail\Central\TenantDeletionMail::REQUESTED)
        <p style="margin:0 0 16px 0;">
            ein Admin hat die Löschung von <strong>{{ $tenant->name }}</strong> ({{ $tenant->appHost() }}) beantragt. Der Zugang ist ab sofort gesperrt, auch für Mitglieder und auf der Homepage.
        </p>

        <p style="margin:0 0 16px 0;">
            Bis <strong>{{ $tenant->deletion_due_at->format('d.m.Y, H:i') }} Uhr</strong> könnt ihr alles wiederherstellen. Danach werden alle Daten endgültig gelöscht und lassen sich nicht zurückholen.
        </p>

        @include('emails.central.partials.button', ['url' => $restoreUrl, 'label' => 'Verein wiederherstellen'])

        <p style="margin:0 0 16px 0;">
            Ihr habt das nicht veranlasst? Stellt den Verein über den Button wieder her und ändert danach die Passwörter eurer Admins.
        </p>
    @elseif($step === \App\Mail\Central\TenantDeletionMail::RESTORED)
        <p style="margin:0 0 16px 0;">
            <strong>{{ $tenant->name }}</strong> ist wieder freigeschaltet. Alle Daten sind erhalten, und ihr könnt euch wie gewohnt anmelden.
        </p>

        @include('emails.central.partials.button', ['url' => $tenant->url().'/login', 'label' => 'Zur Anmeldung'])
    @else
        <p style="margin:0 0 16px 0;">
            die Frist zur Wiederherstellung ist abgelaufen. <strong>{{ $tenant->name }}</strong> wurde mit allen Mitgliedern, Buchungen und Dateien endgültig gelöscht.
        </p>

        <p style="margin:0 0 16px 0;">
            Ausgenommen sind Daten zu bezahlten Rechnungen, die wir gesetzlich aufbewahren müssen. In Sicherungskopien des Servers verschwinden die Daten, sobald diese ablaufen.
        </p>

        <p style="margin:0 0 16px 0;">
            Danke, dass ihr VEMA verwendet habt.
        </p>
    @endif
@endsection
