<?php

namespace App\Rules;

use App\Services\TenantManager;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Name eines Mailservers. Auf der Plattform muss er im Internet stehen: Über
 * interne Adressen könnte ein Verein sonst Dienste des Servers ansprechen.
 */
class PublicMailHost implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $host = (string) $value;

        if (! preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/i', $host)) {
            $fail('Bitte nur den Namen des Servers eingeben, z. B. mail.mein-verein.at.');

            return;
        }

        if (! app(TenantManager::class)->isMultiTenant()) {
            return;
        }

        $addresses = $this->addresses($host);

        if ($addresses === []) {
            $fail('Dieser Server wurde nicht gefunden. Bitte die Schreibweise prüfen.');

            return;
        }

        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                $fail('Dieser Server ist nicht über das Internet erreichbar.');

                return;
            }
        }
    }

    /**
     * @return list<string>
     */
    private function addresses(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }

        $ipv6 = @dns_get_record($host, DNS_AAAA) ?: [];

        return [...(gethostbynamel($host) ?: []), ...array_column($ipv6, 'ipv6')];
    }
}
