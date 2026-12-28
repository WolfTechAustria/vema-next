<?php

namespace App\Enums;

/**
 * Versandstand eines Rundschreibens, ermittelt aus seinen Empfängern.
 */
enum CircularStatus: string
{
    case Draft = 'draft';
    case PartiallySent = 'partially_sent';
    case Sent = 'sent';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Entwurf',
            self::PartiallySent => 'Teilversendet',
            self::Sent => 'Versendet',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-amber-100 text-amber-800',
            self::PartiallySent => 'bg-blue-100 text-blue-800',
            self::Sent => 'bg-emerald-100 text-emerald-800',
        };
    }
}
