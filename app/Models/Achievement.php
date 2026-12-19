<?php

namespace App\Models;

use App\Enums\AmalCategory;
use Carbon\CarbonImmutable;
use Database\Factories\AchievementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One line of the achievements log: what was reached, and the lesson or
 * shukr that came with it.
 *
 * @property int $id
 * @property CarbonImmutable $date
 * @property string $title
 * @property ?AmalCategory $category
 * @property ?string $lesson
 */
class Achievement extends Model
{
    /** @use HasFactory<AchievementFactory> */
    use HasFactory;

    protected $fillable = ['date', 'title', 'category', 'lesson'];

    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'category' => AmalCategory::class,
        ];
    }
}
