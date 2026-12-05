@include('emails.member-application.box-start', ['title' => 'Dein Dienstplan wurde geändert'])

<p style="margin: 0 0 12px 0;">
    Hallo {{ $recipientName }},
</p>

<p style="margin: 0 0 12px 0;">
    der Dienstplan „{{ $planName }}“ wurde angepasst, weil sich die Verfügbarkeit von Helfern geändert hat.
    Für dich ändert sich Folgendes:
</p>

@if(count($added) > 0)
    <p style="margin: 0 0 4px 0;"><strong>Neu für dich</strong></p>
    <ul style="margin: 0 0 12px 0; padding-left: 20px;">
        @foreach($added as $duty)
            <li>{{ $duty }}</li>
        @endforeach
    </ul>
@endif

@if(count($removed) > 0)
    <p style="margin: 0 0 4px 0;"><strong>Nicht mehr eingeteilt</strong></p>
    <ul style="margin: 0 0 12px 0; padding-left: 20px;">
        @foreach($removed as $duty)
            <li>{{ $duty }}</li>
        @endforeach
    </ul>
@endif

<p style="margin: 0 0 12px 0;">
    Alle anderen Dienste bleiben wie bisher.
</p>

@if($portalUrl)
    @include('emails.member-application.button', ['url' => $portalUrl, 'label' => 'Zu meinen Diensten'])
@endif

@include('emails.member-application.box-end')
