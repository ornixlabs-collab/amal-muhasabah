<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * One stretch of the timeline on Today: a prayer and the amal that go with
 * it, or (prayer null) those for any time of the day.
 */
final readonly class DayBlock
{
    /**
     * @param  list<ChecklistEntry>  $entries
     * @param  bool  $hasBegun  its prayer time has come
     */
    public function __construct(
        public ?string $prayer,
        public ?CarbonImmutable $time,
        public array $entries,
        public bool $hasBegun = false,
        public bool $isNow = false,
        public bool $isNext = false,
    ) {}

    /**
     * @return list<ChecklistEntry>
     */
    public function todo(): array
    {
        return array_values(array_filter($this->entries, fn (ChecklistEntry $entry): bool => ! $entry->isDone));
    }

    /**
     * @return list<ChecklistEntry>
     */
    public function finished(): array
    {
        return array_values(array_filter($this->entries, fn (ChecklistEntry $entry): bool => $entry->isDone));
    }
}
