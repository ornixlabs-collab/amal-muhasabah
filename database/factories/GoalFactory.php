<?php

namespace Database\Factories;

use App\Enums\GoalStatus;
use App\Models\Goal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Goal>
 */
class GoalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => 'সূরা মুলক মুখস্থ',
            'category' => null,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'status' => GoalStatus::InProgress,
            'progress' => 40,
            'plan' => null,
            'obstacles' => null,
        ];
    }
}
