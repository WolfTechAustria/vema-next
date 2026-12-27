<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Online erklärter Widerruf eines Vertrags. Ob er berechtigt ist, prüft der
 * Betreiber; Kündigung und Erstattung erledigt er in Stripe.
 */
class ContractWithdrawal extends Model
{
    protected $connection = 'landlord';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
