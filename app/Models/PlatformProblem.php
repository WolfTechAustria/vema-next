<?php

namespace App\Models;

use App\Enums\ClubProblemHint;
use App\Enums\ProblemKind;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Problem im Betrieb der Plattform. Gleiche Probleme eines Vereins stehen in
 * einer Zeile mit Anzahl; erledigte erscheinen neu, wenn sie wieder auftreten.
 */
class PlatformProblem extends Model
{
    public const KEEP_DAYS = 90;

    protected $connection = 'landlord';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ProblemKind::class,
            'club_hint' => ClubProblemHint::class,
            'occurrences' => 'integer',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'resolved_at' => 'datetime',
            'notified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @param  Builder<PlatformProblem>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('resolved_at');
    }

    /**
     * Fehlerseiten, die der Betreiber noch nicht per E-Mail erfahren hat —
     * je Problem höchstens eine E-Mail am Tag.
     *
     * @param  Builder<PlatformProblem>  $query
     */
    public function scopeDueForNotification(Builder $query): void
    {
        $query->whereNull('resolved_at')
            ->where('kind', ProblemKind::Page)
            ->where(fn (Builder $query) => $query
                ->whereNull('notified_at')
                ->orWhere(fn (Builder $query) => $query
                    ->where('notified_at', '<=', now()->subDay())
                    ->whereColumn('last_seen_at', '>', 'notified_at')));
    }
}
