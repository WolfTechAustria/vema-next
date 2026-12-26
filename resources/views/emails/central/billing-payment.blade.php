@extends('emails.central.layout')

@section('title', 'Zahlung erhalten')

@php
    $euro = fn (int $cents) => \App\Models\BillingPayment::euro($cents);
    $details = $payment->details;
    $method = match ($details['payment_method']) {
        'card' => 'Karte',
        'sepa_debit' => 'SEPA-Lastschrift',
        null => '–',
        default => $details['payment_method'],
    };
@endphp

@section('content')
    <p style="margin:0 0 16px 0;">Für diese Zahlung ist eine Rechnung zu schreiben.</p>

    @if($details['country'] !== 'AT')
        <p style="margin:0 0 16px 0; padding:12px; background:#fef2f2; border-radius:6px; font-size:13px; color:#991b1b;">
            Die Rechnungsadresse liegt nicht in Österreich. Bitte den USt.-Satz prüfen, abgebucht wurde mit österreichischer USt.
        </p>
    @endif

    <table cellpadding="4" cellspacing="0" border="0" style="font-size:14px;">
        <tr><td style="color:#6b7280; vertical-align:top;">Verein</td><td><strong>{{ $payment->club_name }}</strong></td></tr>
        <tr><td style="color:#6b7280; vertical-align:top;">Rechnungsadresse</td><td>{{ $details['name'] }}@foreach($details['address'] as $line)<br>{{ $line }}@endforeach</td></tr>
        <tr><td style="color:#6b7280;">E-Mail</td><td>{{ $details['email'] }}</td></tr>
        <tr><td style="color:#6b7280;">UID</td><td>{{ implode(', ', $details['tax_ids']) ?: '–' }}</td></tr>
        <tr><td style="color:#6b7280;">Bezahlt am</td><td>{{ $payment->paid_at->format('d.m.Y') }}</td></tr>
        <tr><td style="color:#6b7280;">Zahlungsart</td><td>{{ $method }}</td></tr>
        <tr><td style="color:#6b7280;">Stripe-Beleg</td><td>{{ $details['stripe_number'] ?? $payment->stripe_invoice_id }}</td></tr>
    </table>

    <table cellpadding="6" cellspacing="0" border="0" width="100%" style="margin-top:16px; font-size:14px; border-top:1px solid #e5e7eb;">
        @foreach($details['lines'] as $line)
            <tr>
                <td>{{ $line['description'] }}<br><span style="color:#6b7280; font-size:12px;">{{ $line['from'] }} bis {{ $line['to'] }}</span></td>
                <td style="text-align:right; white-space:nowrap; vertical-align:top;">{{ $euro($line['cents']) }}</td>
            </tr>
        @endforeach
        <tr><td style="border-top:1px solid #e5e7eb;">Netto</td><td style="border-top:1px solid #e5e7eb; text-align:right;">{{ $euro($payment->net_cents) }}</td></tr>
        <tr><td>USt.</td><td style="text-align:right;">{{ $euro($payment->tax_cents) }}</td></tr>
        <tr><td><strong>Brutto</strong></td><td style="text-align:right;"><strong>{{ $euro($payment->gross_cents) }}</strong></td></tr>
        @if($details['amount_paid'] !== $payment->gross_cents)
            <tr><td>Davon abgebucht (Rest aus Guthaben)</td><td style="text-align:right;">{{ $euro($details['amount_paid']) }}</td></tr>
        @endif
    </table>
@endsection
