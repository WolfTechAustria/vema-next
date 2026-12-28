<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * Wann ein Konto eines Vereins zuletzt etwas aufgerufen hat. Dient nur dazu,
 * vor einem Update zu sehen, ob gerade gearbeitet wird; ohne Namen.
 */
class TenantActivity extends Model
{
    protected $connection = 'landlord';

    protected $table = 'tenant_activity';

    protected $guarded = [];

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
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
     * Gerade aktive Konten je Verein, die meisten zuerst.
     *
     * @return Collection<int, array{club: string, staff: int, members: int, last_seen_at: mixed}>
     */
    public static function currentByClub(): Collection
    {
        return self::query()
            ->with('tenant')
            ->where('last_seen_at', '>=', now()->subMinutes(config('updates.active_minutes')))
            ->get()
            ->groupBy('tenant_id')
            ->map(fn (Collection $accounts) => [
                'club' => (string) $accounts->first()?->tenant?->name,
                'staff' => $accounts->where('guard', 'web')->count(),
                'members' => $accounts->where('guard', 'member')->count(),
                'last_seen_at' => $accounts->max('last_seen_at'),
            ])
            ->sortByDesc(fn (array $club) => $club['staff'] + $club['members'])
            ->values()
            ->toBase();
    }
}
