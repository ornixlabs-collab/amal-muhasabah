<?php

namespace App\Data;

use App\Enums\AmalCategory;

/**
 * The due entries of one journal category for a day.
 */
final readonly class ChecklistGroup
{
    /**
     * @param  list<ChecklistEntry>  $entries
     */
    public function __construct(
        public AmalCategory $category,
        public array $entries,
    ) {}

    public function doneCount(): int
    {
        return count(array_filter($this->entries, fn (ChecklistEntry $entry): bool => $entry->isDone));
    }

    public function total(): int
    {
        return count($this->entries);
    }

    public function isComplete(): bool
    {
        return $this->total() > 0 && $this->doneCount() === $this->total();
    }
}
