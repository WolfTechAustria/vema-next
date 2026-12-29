<?php

namespace App\Models;

use Database\Factories\ClubEventCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Terminkategorie, z. B. „Bezirksliga LG stehend frei“. Mitglieder können
 * Kategorien in ihrem Kalender-Abo und ihrer Terminliste abwählen.
 *
 * @property int $categoryID
 * @property string $name
 * @property list<string> $keywords
 * @property list<string>|null $exceptions
 */
class ClubEventCategory extends Model
{
    /** @use HasFactory<ClubEventCategoryFactory> */
    use HasFactory;

    protected $table = 'tb_event_categories';

    protected $primaryKey = 'categoryID';

    protected $guarded = [];

    protected $casts = [
        'keywords' => 'array',
        'exceptions' => 'array',
    ];

    /**
     * Feldnamen für das Aktivitätsprotokoll (siehe activitySnapshot()).
     *
     * @var array<string, string>
     */
    public const ACTIVITY_LABELS = [
        'name' => 'Name',
        'keywords' => 'Suchbegriffe',
        'exceptions' => 'Ausnahmen',
    ];

    /**
     * Regeln aller Kategorien.
     *
     * @return array<int, array{keywords: list<string>, exceptions: list<string>}> categoryID => Regel
     */
    public static function rules(): array
    {
        return self::query()
            ->orderBy('categoryID')
            ->get()
            ->mapWithKeys(fn (self $category) => [$category->categoryID => [
                'keywords' => $category->keywords,
                'exceptions' => $category->exceptions ?? [],
            ]])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function activitySnapshot(): array
    {
        return [
            'name' => $this->name,
            'keywords' => $this->keywords,
            'exceptions' => $this->exceptions ?? [],
        ];
    }

    /**
     * @return BelongsToMany<ClubEvent, $this>
     */
    public function events(): BelongsToMany
    {
        return $this->belongsToMany(ClubEvent::class, 'tb_event_category_assignments', 'categoryID', 'eventID', 'categoryID', 'eventID');
    }
}
