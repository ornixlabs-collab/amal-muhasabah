<?php

namespace Database\Factories;

use App\Enums\AmalCategory;
use App\Enums\AmalKind;
use App\Enums\AmalSchedule;
use App\Models\AmalItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AmalItem>
 */
class AmalItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'key' => null,
            'category' => fake()->randomElement(AmalCategory::cases()),
            'name' => fake()->randomElement(['ফজর', 'তাহাজ্জুদ', 'সকালের আযকার', 'সদকা', 'দ্বীনী জ্ঞান']),
            'kind' => AmalKind::Check,
            'target_count' => 1,
            'schedule' => AmalSchedule::Daily,
            'schedule_days' => null,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function counter(int $target = 100, string $unit = 'বার'): static
    {
        return $this->state(['kind' => AmalKind::Counter, 'target_count' => $target, 'unit' => $unit]);
    }

    public function weekly(): static
    {
        return $this->state(['schedule' => AmalSchedule::Weekly]);
    }

    /**
     * @param  list<int>  $days  0 = Sunday … 6 = Saturday.
     */
    public function onDays(array $days): static
    {
        return $this->state(['schedule' => AmalSchedule::Days, 'schedule_days' => $days]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
