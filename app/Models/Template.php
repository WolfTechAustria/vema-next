<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Template extends Model
{
    public const MEMBER_WELCOME = 'member_welcome';

    public const STAFF_WELCOME = 'staff_welcome';

    public const FEE_PRESCRIPTION = 'membership_fee_prescription';

    public const FEE_REMINDER = 'membership_fee_reminder';

    /**
     * Darstellung des Betreffs, solange der Verein nichts eingestellt hat.
     *
     * @var array{show: bool, size: int, bold: bool, italic: bool, underline: bool, color: string, align: string}
     */
    public const DEFAULT_SUBJECT_STYLE = [
        'show' => true,
        'size' => 9,
        'bold' => true,
        'italic' => false,
        'underline' => true,
        'color' => '#d00000',
        'align' => 'center',
    ];

    public const DEFAULT_DATE_ALIGN = 'right';

    /**
     * @var list<int>
     */
    public const SUBJECT_SIZES = [8, 9, 10, 11, 12, 14, 16, 18, 20];

    /**
     * @var array<string, string>
     */
    public const ALIGNMENTS = [
        'left' => 'Links',
        'center' => 'Zentriert',
        'right' => 'Rechts',
    ];

    /**
     * Vorlagen, die nur als E-Mail-Text dienen — keine Briefvorlage, also
     * weder Ausgangspunkt für Rundschreiben noch PDF-Vorschau.
     *
     * @var list<string>
     */
    public const MAIL_ONLY_KEYS = [
        self::MEMBER_WELCOME,
        self::STAFF_WELCOME,
    ];

    protected $table = 'tb_templates';

    protected $primaryKey = 'templateID';

    protected $guarded = [];

    protected $casts = [
        'active' => 'boolean',
        'subject_style' => 'array',
    ];

    public function isMailOnly(): bool
    {
        return in_array($this->key, self::MAIL_ONLY_KEYS, true);
    }

    /**
     * Vorschreibung und Erinnerung: Betreff steht im Brief und in der E-Mail.
     */
    public function isFeeLetter(): bool
    {
        return in_array($this->key, [self::FEE_PRESCRIPTION, self::FEE_REMINDER], true);
    }

    /**
     * Betreff einer Vorschreibung oder Erinnerung, solange keiner eingetragen ist.
     */
    public function defaultFeeSubject(): string
    {
        return $this->key === self::FEE_REMINDER
            ? '{{reminder_level}}. Erinnerung Mitgliedsbeitrag {{year}}'
            : 'Mitgliedsbeitrag {{year}}';
    }

    /**
     * @return array{show: bool, size: int, bold: bool, italic: bool, underline: bool, color: string, align: string}
     */
    public function subjectStyle(): array
    {
        /** @var array{show: bool, size: int, bold: bool, italic: bool, underline: bool, color: string, align: string} $style */
        $style = [...self::DEFAULT_SUBJECT_STYLE, ...($this->subject_style ?? [])];

        return $style;
    }

    public function subjectCss(): string
    {
        $style = $this->subjectStyle();

        return sprintf(
            'font-size: %dpt; font-weight: %s; font-style: %s; text-decoration: %s; color: %s; text-align: %s;',
            $style['size'],
            $style['bold'] ? 'bold' : 'normal',
            $style['italic'] ? 'italic' : 'normal',
            $style['underline'] ? 'underline' : 'none',
            $style['color'],
            $style['align'],
        );
    }

    /**
     * Ausrichtung von Ort und Datum im Brief.
     */
    public function dateAlign(): string
    {
        return $this->date_align ?? self::DEFAULT_DATE_ALIGN;
    }

    /**
     * Kurzbeschreibung fürs Aktivitätsprotokoll, z. B. „9 pt, fett, #d00000, zentriert“.
     */
    public function subjectStyleSummary(): string
    {
        $style = $this->subjectStyle();

        return implode(', ', array_filter([
            $style['show'] ? null : 'im Brief ausgeblendet',
            $style['size'].' pt',
            $style['bold'] ? 'fett' : null,
            $style['italic'] ? 'kursiv' : null,
            $style['underline'] ? 'unterstrichen' : null,
            $style['color'],
            mb_strtolower(self::ALIGNMENTS[$style['align']]),
        ]));
    }

    /**
     * Briefvorlagen (Beitragsschreiben, Rundschreiben).
     */
    public function scopeLetters(Builder $query): Builder
    {
        return $query->whereNotIn('key', self::MAIL_ONLY_KEYS);
    }
}
