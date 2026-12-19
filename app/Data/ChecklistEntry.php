<?php

namespace App\Data;

use App\Models\AmalItem;
use App\Models\DailyLog;

/**
 * One row of the day's checklist: the amal plus what was logged for it.
 */
final readonly class ChecklistEntry
{
    public function __construct(
        public AmalItem $item,
        public ?DailyLog $log,
        public bool $isDone,
        public bool $doneOnAnotherDay = false,
    ) {}

    public function count(): int
    {
        return $this->log?->count ?? 0;
    }

    public function isTagged(): bool
    {
        return $this->log?->tagged ?? false;
    }

    /**
     * Counter fill, 0..1, for the row's small progress bar.
     */
    public function counterRatio(): float
    {
        return min(1.0, $this->count() / max(1, $this->item->target_count));
    }
}
