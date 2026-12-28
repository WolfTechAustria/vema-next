<?php

namespace App\Enums;

/**
 * Stand eines Auftrags unter „Updates“ im Plattform-Admin.
 */
enum PlatformUpdateStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Canceled = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Wartet',
            self::Running => 'Läuft',
            self::Succeeded => 'Erledigt',
            self::Failed => 'Fehlgeschlagen',
            self::Canceled => 'Abgebrochen',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800',
            self::Running => 'bg-blue-100 text-blue-800',
            self::Succeeded => 'bg-emerald-100 text-emerald-800',
            self::Failed => 'bg-red-100 text-red-700',
            self::Canceled => 'bg-slate-100 text-slate-600',
        };
    }
}
