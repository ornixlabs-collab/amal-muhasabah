<?php

namespace App\Data;

use App\Enums\AmalCategory;

final readonly class HeatmapRow
{
    /**
     * @param  list<?float>  $cells  one per week of the month; null when nothing was due
     */
    public function __construct(
        public AmalCategory $category,
        public array $cells,
    ) {}
}
