<?php

namespace App\Models;

use App\Enums\PlatformUpdateStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

/**
 * Auftrag aus dem Plattform-Admin: nach Updates suchen oder ein Update
 * einspielen. Ausgeführt wird er nie im Web-Aufruf, sondern vom Scheduler.
 *
 * @property PlatformUpdateStatus $status
 */
class PlatformUpdate extends Model
{
    public const CHECK = 'check';

    public const INSTALL = 'install';

    /**
     * Läuft ein Auftrag länger, wurde er vermutlich vom Server abgebrochen.
     */
    private const STALE_MINUTES = 60;

    protected $connection = 'landlord';

    protected $guarded = [];

    protected $hidden = ['secret'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PlatformUpdateStatus::class,
            'scheduled_for' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'forced' => 'boolean',
            'details' => 'array',
        ];
    }

    /**
     * Wartet oder läuft noch.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeUnfinished(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query
            ->where('status', PlatformUpdateStatus::Pending)
            ->orWhere(fn (Builder $query) => $query
                ->where('status', PlatformUpdateStatus::Running)
                ->where('started_at', '>', now()->subMinutes(self::STALE_MINUTES))));
    }

    public static function nextDue(): ?self
    {
        $isBusy = self::query()->unfinished()->where('status', PlatformUpdateStatus::Running)->exists();

        return $isBusy ? null : self::query()
            ->where('status', PlatformUpdateStatus::Pending)
            ->where('scheduled_for', '<=', now())
            ->orderBy('id')
            ->first();
    }

    /**
     * Für den Scheduler. Fehlt die Tabelle noch (Update eingespielt, Migration
     * noch nicht), dürfen die übrigen Aufgaben nicht mit ausfallen.
     */
    public static function hasDue(): bool
    {
        try {
            return self::nextDue() !== null;
        } catch (QueryException) {
            return false;
        }
    }

    /**
     * Auftrag übernehmen; false, wenn ein anderer Prozess schneller war.
     */
    public function claim(): bool
    {
        $claimed = self::query()
            ->whereKey($this->getKey())
            ->where('status', PlatformUpdateStatus::Pending)
            ->update(['status' => PlatformUpdateStatus::Running, 'started_at' => now()]);

        $this->refresh();

        return $claimed === 1;
    }

    /**
     * Geplantes Update, das den Angemeldeten jetzt schon angekündigt wird.
     */
    public static function announced(): ?self
    {
        return self::query()
            ->where('kind', self::INSTALL)
            ->unfinished()
            ->where('scheduled_for', '<=', now()->addMinutes(config('updates.announce_minutes')))
            ->orderBy('scheduled_for')
            ->first();
    }

    public function isStale(): bool
    {
        return $this->status === PlatformUpdateStatus::Running
            && $this->started_at?->lessThanOrEqualTo(now()->subMinutes(self::STALE_MINUTES));
    }

    public function appendLog(string $line): void
    {
        $this->update(['log' => $this->log.$line."\n"]);
    }
}
