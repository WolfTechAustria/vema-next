<?php

namespace App\Models;

use App\Enums\EventResponseStatus;
use Database\Factories\ClubEventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Allgemeiner Vereinstermin (Sitzung, Fest, Ausrückung …) — unabhängig
 * von den Diensten im Dienstplan.
 */
class ClubEvent extends Model
{
    /** @use HasFactory<ClubEventFactory> */
    use HasFactory;

    protected $table = 'tb_events';

    protected $primaryKey = 'eventID';

    protected $guarded = [];

    /**
     * Kategorie nach den Suchbegriffen zuordnen (EventCategorizer) …
     */
    public const CATEGORY_AUTO = 'auto';

    /**
     * … oder beim Termin selbst gewählt (auch „Keine“).
     */
    public const CATEGORY_MANUAL = 'manual';

    protected $attributes = [
        'category_mode' => self::CATEGORY_AUTO,
    ];

    protected $casts = [
        'external_categories' => 'array',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'all_day' => 'boolean',
        'rsvp_enabled' => 'boolean',
        'show_on_homepage' => 'boolean',
        'attendance_taken_at' => 'datetime',
    ];

    /**
     * Feldnamen für das Aktivitätsprotokoll (siehe activitySnapshot()).
     *
     * @var array<string, string>
     */
    public const ACTIVITY_LABELS = [
        'title' => 'Titel',
        'starts_at' => 'Beginn',
        'ends_at' => 'Ende',
        'all_day' => 'Ganztägig',
        'location' => 'Ort',
        'description' => 'Beschreibung',
        'rsvp_enabled' => 'Zu-/Absage möglich',
        'show_on_homepage' => 'Auf der Homepage',
        'members' => 'Sichtbar für',
        'category' => 'Kategorie',
        'series' => 'Wiederholung',
    ];

    /**
     * Momentaufnahme für das Aktivitätsprotokoll (vor und nach einer
     * Änderung, siehe ActivityLogger::changes()).
     *
     * @return array<string, mixed>
     */
    public function activitySnapshot(): array
    {
        $this->unsetRelation('members');

        return [
            'title' => $this->title,
            'starts_at' => $this->starts_at,
            'ends_at' => $this->ends_at,
            'all_day' => (bool) $this->all_day,
            'location' => $this->location,
            'description' => $this->description,
            'rsvp_enabled' => (bool) $this->rsvp_enabled,
            'show_on_homepage' => (bool) $this->show_on_homepage,
            'members' => $this->members->isEmpty()
                ? 'alle Mitglieder'
                : $this->members->map(fn (Member $member) => $member->full_name)->all(),
            'category' => $this->category_mode === self::CATEGORY_MANUAL
                ? ($this->categories()->pluck('name')->implode(', ') ?: 'Keine')
                : 'Automatisch nach Titel',
        ];
    }

    /**
     * Bezeichnung im Aktivitätsprotokoll, z. B. „Sommerfest“ (04.07.2026).
     */
    public function activityName(): string
    {
        return '„'.$this->title.'“ ('.$this->starts_at->format('d.m.Y').')';
    }

    public function responses(): HasMany
    {
        return $this->hasMany(ClubEventResponse::class, 'eventID', 'eventID');
    }

    /**
     * Erfasste Anwesenheit (eine Zeile je Mitglied der Anwesenheitsliste).
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(ClubEventAttendance::class, 'eventID', 'eventID');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(ClubEventSource::class, 'sourceID', 'sourceID');
    }

    /**
     * @return BelongsToMany<ClubEventCategory, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(ClubEventCategory::class, 'tb_event_category_assignments', 'eventID', 'categoryID', 'eventID', 'categoryID');
    }

    public function series(): BelongsTo
    {
        return $this->belongsTo(ClubEventSeries::class, 'seriesID', 'seriesID');
    }

    public function isPartOfSeries(): bool
    {
        return $this->seriesID !== null;
    }

    /**
     * Aus einem externen Kalender übernommen – wird beim Sync überschrieben
     * und ist daher nicht bearbeitbar.
     */
    public function isExternal(): bool
    {
        return $this->sourceID !== null;
    }

    /**
     * Mitglieder, die diesen Termin sehen — leer bedeutet: alle.
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(
            Member::class,
            'tb_event_members',
            'eventID',
            'memberID',
            'eventID',
            'memberID'
        )->withTimestamps();
    }

    /**
     * Für das Mitglied sichtbar: eigene Termine ohne Einschränkung oder mit
     * diesem Mitglied, dazu Termine aktiver externer Kalender.
     */
    public function scopeVisibleTo(Builder $query, Member $member): Builder
    {
        return $query->where(function (Builder $query) use ($member) {
            $query->where(function (Builder $query) use ($member) {
                $query->whereNull('sourceID')
                    ->where(function (Builder $query) use ($member) {
                        $query->whereDoesntHave('members')
                            ->orWhereHas('members', fn (Builder $query) => $query->where('tb_members.memberID', $member->memberID));
                    });
            })->orWhereHas('source', fn (Builder $query) => $query->where('active', true));
        });
    }

    /**
     * Ohne Termine, deren Kategorien das Mitglied alle abgewählt hat. Immer
     * dabei sind Termine ohne Kategorie, gezielt für das Mitglied
     * freigegebene und zugesagte Termine.
     *
     * @param  Builder<ClubEvent>  $query
     * @return Builder<ClubEvent>
     */
    public function scopeChosenBy(Builder $query, Member $member): Builder
    {
        return $query->where(function (Builder $query) use ($member) {
            $query->whereDoesntHave('categories')
                ->orWhereHas('categories', fn (Builder $query) => $query->whereNotIn(
                    'tb_event_categories.categoryID',
                    $member->hiddenEventCategories()->select('tb_event_categories.categoryID')
                ))
                ->orWhereHas('members', fn (Builder $query) => $query->where('tb_members.memberID', $member->memberID))
                ->orWhereHas('responses', fn (Builder $query) => $query
                    ->where('memberID', $member->memberID)
                    ->where('status', EventResponseStatus::Attending));
        });
    }

    /**
     * Inhalt des persönlichen iCal-Abos: eigene Termine plus Termine der
     * Quellen, die das Mitglied ausdrücklich übernommen hat, jeweils ohne
     * abgewählte Kategorien.
     */
    public function scopeInCalendarOf(Builder $query, Member $member): Builder
    {
        return $query->visibleTo($member)
            ->chosenBy($member)
            ->where(function (Builder $query) use ($member) {
                $query->whereNull('sourceID')
                    ->orWhereIn('sourceID', $member->subscribedEventSources()->select('tb_event_sources.sourceID'));
            });
    }

    /**
     * Öffentlich auf der Vereinshomepage: eigene, freigegebene Termine ohne
     * Einschränkung auf bestimmte Mitglieder sowie alle Termine aktiver
     * externer Kalender, die für die Homepage freigegeben sind.
     */
    public function scopeOnHomepage(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->where(function (Builder $query) {
                $query->whereNull('sourceID')
                    ->where('show_on_homepage', true)
                    ->whereDoesntHave('members');
            })->orWhereHas('source', fn (Builder $query) => $query->where('active', true)->where('show_on_homepage', true));
        });
    }

    /**
     * Termine, die heute oder später stattfinden (bzw. noch laufen).
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->where('starts_at', '>=', now()->startOfDay())
                ->orWhere('ends_at', '>=', now());
        });
    }

    public function scopePast(Builder $query): Builder
    {
        return $query->where('starts_at', '<', now()->startOfDay())
            ->where(function (Builder $query) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '<', now());
            });
    }

    public function responseFor(Member $member): ?ClubEventResponse
    {
        return $this->responses
            ->firstWhere('memberID', $member->memberID);
    }

    public function countResponses(EventResponseStatus $status): int
    {
        return $this->responses
            ->where('status', $status)
            ->count();
    }

    /**
     * Lesbarer Zeitraum, z. B. „Sa, 12.10.2026, 19:00 – 22:00“.
     */
    public function formattedPeriod(): string
    {
        $start = $this->starts_at;
        $end = $this->ends_at;

        if ($this->all_day) {
            if ($end && ! $end->isSameDay($start)) {
                return $start->translatedFormat('D, d.m.Y').' – '.$end->translatedFormat('D, d.m.Y');
            }

            return $start->translatedFormat('D, d.m.Y').' (ganztägig)';
        }

        if (! $end) {
            return $start->translatedFormat('D, d.m.Y, H:i');
        }

        if ($end->isSameDay($start)) {
            return $start->translatedFormat('D, d.m.Y, H:i').' – '.$end->format('H:i');
        }

        return $start->translatedFormat('D, d.m.Y, H:i').' – '.$end->translatedFormat('D, d.m.Y, H:i');
    }
}
