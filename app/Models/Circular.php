<?php

namespace App\Models;

use App\Enums\CircularStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Circular extends Model
{
    protected $table = 'tb_circulars';

    protected $primaryKey = 'circularID';

    protected $guarded = [];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<Template, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(
            Template::class,
            'templateID',
            'templateID'
        );
    }

    /**
     * @return HasMany<CircularRecipient, $this>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(
            CircularRecipient::class,
            'circularID',
            'circularID',
        );
    }

    /**
     * @return HasMany<CircularAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(
            CircularAttachment::class,
            'circularID',
            'circularID'
        );
    }

    /**
     * Versandstand laut Empfängern. Die Spalte „status“ kennt nur Entwurf und
     * versendet; nachträglich ergänzte Empfänger machen daraus wieder „teilversendet“.
     */
    public function deliveryStatus(): CircularStatus
    {
        $sent = $this->recipients->whereNotNull('sent_at')->isNotEmpty();
        $open = $this->recipients->whereNull('sent_at')->isNotEmpty();

        return match (true) {
            ! $sent && $this->status !== 'sent' => CircularStatus::Draft,
            $open => CircularStatus::PartiallySent,
            default => CircularStatus::Sent,
        };
    }

    /**
     * Gilt als versendet, sobald niemand mehr offen ist — auch wenn die letzten
     * offenen Empfänger entfernt statt beschickt wurden.
     */
    public function markSentWhenComplete(): void
    {
        $this->load('recipients');

        if ($this->status !== 'sent' && $this->deliveryStatus() === CircularStatus::Sent) {
            $this->update([
                'status' => 'sent',
                'sent_at' => $this->recipients->max('sent_at'),
            ]);
        }
    }
}
