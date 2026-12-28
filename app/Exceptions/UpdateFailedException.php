<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Ein Schritt des Updates ist fehlgeschlagen. Die Meldung ist für den
 * Betreiber bestimmt, die Ausgabe des Schritts steht im Protokoll.
 */
class UpdateFailedException extends RuntimeException
{
    public function __construct(string $message, public bool $maintenanceActive = false)
    {
        parent::__construct($message);
    }
}
