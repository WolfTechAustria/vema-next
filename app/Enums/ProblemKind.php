<?php

namespace App\Enums;

/**
 * Art eines Problems im Plattform-Admin.
 */
enum ProblemKind: string
{
    case Page = 'page';
    case Task = 'task';
    case Mail = 'mail';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Page => 'Fehlerseite',
            self::Task => 'Automatische Aufgabe',
            self::Mail => 'E-Mail',
            self::Other => 'Sonstiges',
        };
    }
}
