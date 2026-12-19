<?php

namespace Database\Factories;

use App\Enums\Badge;
use App\Models\Milestone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Milestone>
 */
class MilestoneFactory extends Factory
{
    public function definition(): array
    {
        return ['key' => Badge::Tahajjud7, 'unlocked_on' => '2026-12-18', 'seen_at' => null];
    }
}
