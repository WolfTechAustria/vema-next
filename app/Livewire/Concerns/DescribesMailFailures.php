<?php

namespace App\Livewire\Concerns;

use Symfony\Component\Mailer\Exception\UnexpectedResponseException;
use Symfony\Component\Mime\Exception\RfcComplianceException;
use Throwable;

trait DescribesMailFailures
{
    /**
     * Grund in Klammern für die Liste der nicht erreichten Empfänger.
     */
    private function mailFailureReason(Throwable $exception): string
    {
        $addressRejected = $exception instanceof RfcComplianceException
            || ($exception instanceof UnexpectedResponseException && $exception->getCode() >= 550 && $exception->getCode() <= 553);

        return $addressRejected ? ' (E-Mail-Adresse abgelehnt)' : ' (Versand fehlgeschlagen)';
    }
}
