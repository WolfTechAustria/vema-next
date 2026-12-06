<?php

namespace App\Services;

use App\Models\Setting;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * EPC-QR-Code („GiroCode“) für SEPA-Überweisungen: Banking-Apps übernehmen
 * daraus Empfänger, IBAN, Betrag und Verwendungszweck.
 */
class EpcQrCode
{
    /**
     * Inhalt des Codes laut EPC069-12; null, wenn der Verein keine IBAN hinterlegt hat.
     */
    public function payload(float $amount, string $reference, ?Setting $settings = null): ?string
    {
        $settings ??= Setting::current();
        $iban = strtoupper(preg_replace('/\s+/', '', (string) $settings->iban));

        if ($iban === '') {
            return null;
        }

        return implode("\n", [
            'BCD',
            '002',
            '1',
            'SCT',
            strtoupper(preg_replace('/\s+/', '', (string) $settings->bic)),
            mb_substr((string) $settings->name, 0, 70),
            $iban,
            $amount > 0 ? 'EUR'.number_format($amount, 2, '.', '') : '',
            '',
            '',
            mb_substr($reference, 0, 140),
        ]);
    }

    /**
     * SVG als Daten-URI, direkt in <img src> von DomPDF oder HTML verwendbar.
     */
    public function dataUri(float $amount, string $reference, ?Setting $settings = null): ?string
    {
        $payload = $this->payload($amount, $reference, $settings);

        if ($payload === null) {
            return null;
        }

        $writer = new Writer(new ImageRenderer(new RendererStyle(240, 0), new SvgImageBackEnd));
        $svg = $writer->writeString($payload, 'UTF-8', ErrorCorrectionLevel::M());

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
