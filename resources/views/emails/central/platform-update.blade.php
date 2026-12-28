@extends('emails.central.layout')

@section('title', $update->error === null ? 'Update eingespielt' : 'Update fehlgeschlagen')

@section('content')
    @if($update->error === null)
        <p style="margin:0 0 16px 0;">
            @if($update->details['installed'] ?? false)
                Das Update wurde am {{ $update->finished_at->format('d.m.Y') }} um {{ $update->finished_at->format('H:i') }} Uhr eingespielt. VEMA ist wieder erreichbar.
            @else
                Es gab nichts einzuspielen, VEMA war schon auf dem neuesten Stand.
            @endif
        </p>
    @else
        <p style="margin:0 0 16px 0;">
            <strong>Das Update ist fehlgeschlagen.</strong>
            {{ $maintenance ? 'Alle Vereine sehen die Wartungsseite, bis du eingreifst.' : 'VEMA läuft weiter.' }}
        </p>

        <p style="margin:0 0 16px 0; white-space:pre-line;">{{ $update->error }}</p>

        @if($maintenance)
            <p style="margin:0 0 16px 0;">
                Mit diesem Link kommst du trotz Wartungsseite in den Plattform-Admin. Öffne danach „Updates“. Bitte gib den Link nicht weiter.
            </p>

            @include('emails.central.partials.button', ['url' => $bypassUrl, 'label' => 'Zugang öffnen'])
        @endif
    @endif

    @include('emails.central.partials.button', ['url' => route('central.admin.updates'), 'label' => 'Updates öffnen'])
@endsection
