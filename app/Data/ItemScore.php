<?php

namespace App\Data;

use App\Models\AmalItem;

final readonly class ItemScore
{
    public function __construct(
        public AmalItem $item,
        public int $done,
        public int $due,
    ) {}

    public function ratio(): float
    {
        return $this->due === 0 ? 0.0 : $this->done / $this->due;
    }
}
