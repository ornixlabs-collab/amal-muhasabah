<?php

namespace App\Data;

use App\Enums\Badge;
use Carbon\CarbonImmutable;

/**
 * Where one badge stands. `progress` never exceeds `target`; an unlocked
 * badge shows full even if the run behind it has since broken.
 */
final readonly class BadgeStatus
{
    public function __construct(
        public Badge $badge,
        public int $progress,
        public int $target,
        public ?CarbonImmutable $unlockedOn,
        public bool $isNew,
    ) {}

    public function isUnlocked(): bool
    {
        return $this->unlockedOn !== null;
    }

    public function ratio(): float
    {
        return $this->target === 0 ? 0.0 : $this->progress / $this->target;
    }
}
