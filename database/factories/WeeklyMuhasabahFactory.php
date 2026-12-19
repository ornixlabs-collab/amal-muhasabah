<?php

namespace Database\Factories;

use App\Models\WeeklyMuhasabah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeeklyMuhasabah>
 */
class WeeklyMuhasabahFactory extends Factory
{
    public function definition(): array
    {
        return [
            'week_start' => '2026-12-12',
            'heart_rating' => fake()->numberBetween(1, WeeklyMuhasabah::MAX_HEART),
            'went_well' => 'ফজর জামাতে পড়েছি',
            'shortfalls' => null,
            'tawbah' => null,
            'resolutions' => ['সকালের আযকার', '', ''],
            'learned' => null,
            'score_done' => 30,
            'score_due' => 40,
        ];
    }
}
