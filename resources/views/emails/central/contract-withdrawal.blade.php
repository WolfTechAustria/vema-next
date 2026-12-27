@extends('emails.central.layout')

@section('title', 'Widerruf eingegangen')

@section('content')
    <p style="margin:0 0 16px 0;">
        @if($forOperator)
            Über das Online-Formular ist ein Widerruf eingegangen.
        @else
            Guten Tag {{ $withdrawal->name }},<br><br>
            wir bestätigen den Eingang Ihres Widerrufs am
            <strong>{{ $withdrawal->received_at->format('d.m.Y') }} um {{ $withdrawal->received_at->format('H:i') }} Uhr</strong>
            mit folgendem Inhalt:
        @endif
    </p>

    <p style="margin:0 0 16px 0;">
        „Hiermit widerrufe ich den unten genannten Vertrag über die Nutzung von VEMA.“
    </p>

    <table cellpadding="4" cellspacing="0" border="0" style="font-size:14px; margin:0 0 16px 0;">
        <tr><td style="color:#6b7280; vertical-align:top;">Name</td><td>{{ $withdrawal->name }}</td></tr>
        <tr><td style="color:#6b7280; vertical-align:top;">E-Mail</td><td>{{ $withdrawal->email }}</td></tr>
        <tr><td style="color:#6b7280; vertical-align:top;">Verein</td><td>{{ $withdrawal->club }}</td></tr>
        <tr><td style="color:#6b7280; vertical-align:top;">Vertrag</td><td>{!! nl2br(e($withdrawal->contract)) !!}</td></tr>
        <tr><td style="color:#6b7280; vertical-align:top;">Eingegangen</td><td>{{ $withdrawal->received_at->format('d.m.Y, H:i') }} Uhr</td></tr>
    </table>

    @if($forOperator)
        <p style="margin:0 0 16px 0;">
            Bitte prüfen, ob ein Widerrufsrecht besteht und ob die Angaben wirklich vom Verein stammen. Danach das Abo in Stripe beenden und den Betrag erstatten. VEMA macht das nicht automatisch.
        </p>

        @include('emails.central.partials.button', ['url' => route('central.admin.withdrawals'), 'label' => 'Widerrufe öffnen'])
    @else
        <p style="margin:0 0 16px 0;">
            Wir prüfen Ihren Widerruf und melden uns bei Ihnen. Diese E-Mail bestätigt nur den Eingang. Bitte bewahren Sie sie auf.
        </p>
    @endif
@endsection
