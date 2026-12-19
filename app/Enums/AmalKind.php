<?php

namespace App\Enums;

/**
 * Check: a single tick. Counter: a tally (tasbih, pages) that is done once
 * it reaches the item's target_count.
 */
enum AmalKind: string
{
    case Check = 'check';
    case Counter = 'counter';

    public function label(): string
    {
        return __("amal.kinds.{$this->value}");
    }
}
