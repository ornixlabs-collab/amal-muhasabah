<?php

namespace App\Services;

use App\Data\ChecklistGroup;
use App\Data\DayProgress;
use Carbon\CarbonInterface;

/**
 * Daily score: done amal over due amal. Weekly and monthly scores join in
 * Phases 3 and 4.
 */
class Scoring
{
    public function __construct(private ChecklistService $checklist) {}

    public function forDate(CarbonInterface $date): DayProgress
    {
        return $this->forGroups($this->checklist->forDate($date));
    }

    /**
     * @param  list<ChecklistGroup>  $groups
     */
    public function forGroups(array $groups): DayProgress
    {
        return new DayProgress(
            done: array_sum(array_map(fn (ChecklistGroup $group): int => $group->doneCount(), $groups)),
            total: array_sum(array_map(fn (ChecklistGroup $group): int => $group->total(), $groups)),
        );
    }
}
