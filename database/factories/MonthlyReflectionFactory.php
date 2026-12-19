<?php

namespace Database\Factories;

use App\Models\MonthlyReflection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MonthlyReflection>
 */
class MonthlyReflectionFactory extends Factory
{
    public function definition(): array
    {
        return ['month' => '2026-12-01', 'niyyah' => null, 'notes' => null];
    }
}
