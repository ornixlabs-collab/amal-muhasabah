<?php

namespace App\Data;

use App\Enums\WeekCell;
use App\Models\AmalItem;

/**
 * One amal across the week. A weekly amal is due once; other amal are due
 * on each scheduled day that has come so far.
 */
final readonly class WeekRow
{
    /**
     * @param  array<string, WeekCell>  $cells  keyed Y-m-d, Saturday first
     */
    public function __construct(
        public AmalItem $item,
        public array $cells,
        public int $done,
        public int $due,
    ) {}
}
