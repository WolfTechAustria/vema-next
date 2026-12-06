{{--
    Zahlungskasten für Vorschreibung und Erinnerung: Bankdaten, Betrag,
    Zahlungsreferenz als Verwendungszweck und EPC-QR-Code („GiroCode“).
    Erwartet $entry (MembershipFeeEntry) und $amount.
--}}
@php
    $paymentSettings = \App\Models\Setting::current();
    $paymentReference = app(\App\Services\MembershipFeePaymentReference::class)->for($entry);
    $paymentAmount = (float) ($amount ?? $entry->amount ?? $entry->year?->default_amount);
    $paidBySepa = $entry->payment_method === 'sepa'
        || ($entry->member?->activeSepaMandate !== null && app(\App\Services\PlanEntitlements::class)->allows(\App\Enums\Feature::SepaDirectDebit));
    $paymentQr = $paidBySepa || $paymentAmount <= 0 ? null : app(\App\Services\EpcQrCode::class)->dataUri($paymentAmount, $paymentReference, $paymentSettings);
@endphp

@if($paymentAmount <= 0)
    {{-- Beitragsfrei: keine Zahlungsaufforderung. --}}
@elseif($paidBySepa)
    <div style="margin-top: 3mm; padding: 2.5mm 3mm; border: 0.3mm solid #999; font-size: 8.5pt;">
        Der Betrag wird per <strong>SEPA-Lastschrift</strong> von Ihrem Konto eingezogen. Bitte nicht überweisen.
    </div>
@elseif($paymentSettings->iban)
    <table style="width: 100%; margin-top: 3mm; border-collapse: collapse; border: 0.3mm solid #999;">
        <tr>
            <td style="vertical-align: top; padding: 2.5mm 3mm; font-size: 8.5pt; line-height: 1.4;">
                <strong>Bitte überweisen Sie an:</strong><br>
                Empfänger: {{ $paymentSettings->name }}<br>
                IBAN: {{ trim(chunk_split(strtoupper(str_replace(' ', '', $paymentSettings->iban)), 4, ' ')) }}<br>
                @if($paymentSettings->bic)
                    BIC: {{ $paymentSettings->bic }}<br>
                @endif
                Betrag: {{ number_format($paymentAmount, 2, ',', '.') }} €<br>
                <strong>Verwendungszweck: {{ $paymentReference }}</strong>
                <div style="margin-top: 1.5mm; font-size: 7.5pt; color: #555;">
                    Bitte geben Sie den Verwendungszweck genau so an – so können wir Ihre Zahlung automatisch zuordnen.
                </div>
            </td>
            @if($paymentQr)
                <td style="width: 28mm; vertical-align: top; padding: 2mm; text-align: center; font-size: 6.5pt; color: #555;">
                    <img src="{{ $paymentQr }}" style="width: 24mm; height: 24mm;"><br>
                    Mit Banking-App scannen
                </td>
            @endif
        </tr>
    </table>
@endif
