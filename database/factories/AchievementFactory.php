<?php

namespace Database\Factories;

use App\Models\Achievement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Achievement>
 */
class AchievementFactory extends Factory
{
    public function definition(): array
    {
        return ['date' => '2026-12-18', 'title' => 'পুরো সপ্তাহ ফজর জামাতে', 'category' => null, 'lesson' => null];
    }
}
