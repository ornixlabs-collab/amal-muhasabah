<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * The journal week as a printed-style checklist: columns, rows and totals.
 * The weekly score is done over due across all rows, counting only days
 * that have come so far.
 */
final readonly class WeekReport
{
    /**
     * @param  list<WeekDay>  $days
     * @param  list<WeekSection>  $sections
     */
    public function __construct(
        public CarbonImmutable $start,
        public array $days,
        public array $sections,
        public int $done,
        public int $due,
        public bool $isCurrentWeek,
    ) {}

    public function end(): CarbonImmutable
    {
        return $this->start->addDays(6);
    }

    public function ratio(): float
    {
        return $this->due === 0 ? 0.0 : $this->done / $this->due;
    }

    /**
     * The past or present day with the highest score; earliest wins a tie.
     */
    public function bestDay(): ?WeekDay
    {
        $best = null;

        foreach ($this->days as $day) {
            if ($day->progress === null || $day->progress->total === 0) {
                continue;
            }

            if ($best === null || $day->progress->ratio() > $best->progress->ratio()) {
                $best = $day;
            }
        }

        return $best;
    }
}
