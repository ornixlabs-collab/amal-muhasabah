<?php

namespace Database\Factories;

use App\Models\AmalItem;
use App\Models\DailyLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyLog>
 */
class DailyLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'date' => '2026-12-19',
            'amal_item_id' => AmalItem::factory(),
            'done' => false,
            'count' => 0,
            'tagged' => false,
        ];
    }
}
