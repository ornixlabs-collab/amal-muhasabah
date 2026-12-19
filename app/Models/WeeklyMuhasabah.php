<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\WeeklyMuhasabahFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The Friday self-reckoning for one journal week, with the week's score
 * as it stood when it was saved.
 *
 * @property int $id
 * @property CarbonImmutable $week_start
 * @property ?int $heart_rating 1–5
 * @property ?string $went_well
 * @property ?string $shortfalls
 * @property ?string $tawbah
 * @property list<string> $resolutions always three, blank when unused
 * @property ?string $learned
 * @property int $score_done
 * @property int $score_due
 */
class WeeklyMuhasabah extends Model
{
    /** @use HasFactory<WeeklyMuhasabahFactory> */
    use HasFactory;

    public const RESOLUTIONS = 3;

    public const MAX_HEART = 5;

    protected $table = 'weekly_muhasabahs';

    protected $fillable = [
        'week_start',
        'heart_rating',
        'went_well',
        'shortfalls',
        'tawbah',
        'resolutions',
        'learned',
        'score_done',
        'score_due',
    ];

    protected $attributes = [
        'resolutions' => '["","",""]',
        'score_done' => 0,
        'score_due' => 0,
    ];

    protected function casts(): array
    {
        return [
            'week_start' => 'immutable_date',
            'heart_rating' => 'integer',
            'resolutions' => 'array',
            'score_done' => 'integer',
            'score_due' => 'integer',
        ];
    }

    public function scoreRatio(): float
    {
        return $this->score_due === 0 ? 0.0 : $this->score_done / $this->score_due;
    }

    /** Whether anything was actually written: a rating, a reflection or a resolution. */
    public function isWritten(): bool
    {
        $texts = [$this->went_well, $this->shortfalls, $this->tawbah, $this->learned, ...$this->resolutions];

        return $this->heart_rating !== null
            || array_filter($texts, fn (?string $text): bool => trim((string) $text) !== '') !== [];
    }
}
