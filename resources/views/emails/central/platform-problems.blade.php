@extends('emails.central.layout')

@section('title', $problems->count() === 1 ? 'Neue Fehlerseite' : 'Neue Fehlerseiten')

@section('content')
    @foreach($problems as $problem)
        <p style="margin:0 0 16px 0;">
            <strong>{{ $problem->tenant->name ?? 'Plattform' }}</strong><br>
            {{ $problem->title }}<br>
            <span style="color:#6b7280;">{{ $problem->last_seen_at->format('d.m.Y H:i') }} Uhr{{ $problem->occurrences > 1 ? ', bisher '.$problem->occurrences.'-mal' : '' }}</span>
        </p>
    @endforeach

    <p style="margin:0 0 16px 0;">Zu demselben Problem bekommst du höchstens eine E-Mail am Tag.</p>

    @include('emails.central.partials.button', ['url' => route('central.admin.problems'), 'label' => 'Probleme öffnen'])
@endsection
