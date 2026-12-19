<?php

namespace App\Models;

use App\Enums\AmalCategory;
use App\Enums\GoalStatus;
use Carbon\CarbonImmutable;
use Database\Factories\GoalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A personal goal from the Plan & Goals page of the journal.
 *
 * @property int $id
 * @property string $title
 * @property ?AmalCategory $category
 * @property CarbonImmutable $start_date
 * @property ?CarbonImmutable $end_date
 * @property GoalStatus $status
 * @property int $progress 0–100
 * @property ?string $plan how I will do it
 * @property ?string $obstacles obstacles and their solutions
 */
class Goal extends Model
{
    /** @use HasFactory<GoalFactory> */
    use HasFactory;

    public const MAX_PROGRESS = 100;

    protected $fillable = ['title', 'category', 'start_date', 'end_date', 'status', 'progress', 'plan', 'obstacles'];

    protected $attributes = [
        'status' => 'not_started',
        'progress' => 0,
    ];

    protected function casts(): array
    {
        return [
            'category' => AmalCategory::class,
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'status' => GoalStatus::class,
            'progress' => 'integer',
        ];
    }

    /** Days from start to end, both included; null with no end date. */
    public function durationDays(): ?int
    {
        return $this->end_date === null ? null : (int) $this->start_date->diffInDays($this->end_date) + 1;
    }
}
