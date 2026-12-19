<?php

namespace App\Data;

use App\Models\AmalItem;

final readonly class ItemStreak
{
    public function __construct(
        public AmalItem $item,
        public Streak $streak,
    ) {}
}
