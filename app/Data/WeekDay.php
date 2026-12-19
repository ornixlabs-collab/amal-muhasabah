<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * One column of the weekly grid. Future days carry no progress.
 */
final readonly class WeekDay
{
    public function __construct(
        public CarbonImmutable $date,
        public ?DayProgress $progress,
        public bool $isToday,
        public bool $isFuture,
    ) {}
}
