<?php

namespace App\Data;

final readonly class DayProgress
{
    public function __construct(
        public int $done,
        public int $total,
    ) {}

    public function ratio(): float
    {
        return $this->total === 0 ? 0.0 : $this->done / $this->total;
    }

    public function isComplete(): bool
    {
        return $this->total > 0 && $this->done === $this->total;
    }
}
