<?php

namespace App\Models;

use App\Enums\Badge;
use Carbon\CarbonImmutable;
use Database\Factories\MilestoneFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A badge that has been unlocked. `seen_at` stays null until the badge has
 * been shown once, so its unlock animation plays only the first time.
 *
 * @property int $id
 * @property Badge $key
 * @property CarbonImmutable $unlocked_on
 * @property ?CarbonImmutable $seen_at
 */
class Milestone extends Model
{
    /** @use HasFactory<MilestoneFactory> */
    use HasFactory;

    protected $fillable = ['key', 'unlocked_on', 'seen_at'];

    protected function casts(): array
    {
        return [
            'key' => Badge::class,
            'unlocked_on' => 'immutable_date',
            'seen_at' => 'immutable_datetime',
        ];
    }
}
