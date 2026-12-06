<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aus einem Kontoauszug eingelesene Gutschrift. Merkt sich, ob sie einem
 * Mitgliedsbeitrag zugeordnet, ignoriert oder noch offen ist – und schützt
 * so vor doppeltem Verbuchen beim erneuten Import.
 */
class BankTransaction extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_MATCHED = 'matched';

    public const STATUS_IGNORED = 'ignored';

    protected $table = 'tb_bank_transactions';

    protected $primaryKey = 'transactionID';

    protected $guarded = [];

    protected $hidden = ['debtor_iban'];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'amount' => 'decimal:2',
            'debtor_iban' => 'encrypted',
            'entryID' => 'integer',
            'cashBookEntryID' => 'integer',
        ];
    }

    /**
     * Fingerabdruck einer IBAN für die Suche, ohne sie im Klartext zu speichern.
     */
    public static function ibanHash(?string $iban): ?string
    {
        $normalized = strtoupper(preg_replace('/\s+/', '', (string) $iban));

        return $normalized === '' ? null : hash_hmac('sha256', $normalized, (string) config('app.key'));
    }

    /**
     * @return BelongsTo<MembershipFeeEntry, $this>
     */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(MembershipFeeEntry::class, 'entryID', 'entryID');
    }

    /**
     * @return BelongsTo<CashBookEntry, $this>
     */
    public function cashBookEntry(): BelongsTo
    {
        return $this->belongsTo(CashBookEntry::class, 'cashBookEntryID', 'cashBookEntryID');
    }
}
