<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bezahlter Betrag eines Vereins — Grundlage für die Rechnung, die der
 * Betreiber selbst schreibt.
 */
class BillingPayment extends Model
{
    protected $connection = 'landlord';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'details' => 'array',
            'net_cents' => 'integer',
            'tax_cents' => 'integer',
            'gross_cents' => 'integer',
            'paid_at' => 'datetime',
            'emailed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public static function euro(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '.').' €';
    }
}
