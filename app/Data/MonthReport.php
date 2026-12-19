<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * The monthly review. A journal week belongs to the month its Saturday
 * falls in, so each bar matches the weekly screen exactly.
 */
final readonly class MonthReport
{
    /**
     * @param  list<WeekReport>  $weeks  every week starting in the month, oldest first
     * @param  list<HeatmapRow>  $heatmap  one row per category that has amal
     * @param  list<ItemStreak>  $streaks  longest running streaks, longest first
     */
    public function __construct(
        public CarbonImmutable $month,
        public array $weeks,
        public array $heatmap,
        public int $done,
        public int $due,
        public int $fullDays,
        public ?ItemScore $mostConsistent,
        public ?ItemScore $weakest,
        public array $streaks,
        public bool $hasStarted,
        public bool $isCurrentMonth,
    ) {}

    public function ratio(): float
    {
        return $this->due === 0 ? 0.0 : $this->done / $this->due;
    }
}
