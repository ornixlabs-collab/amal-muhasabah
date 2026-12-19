<?php

namespace App\Data;

use App\Enums\AmalCategory;

final readonly class WeekSection
{
    /**
     * @param  list<WeekRow>  $rows
     */
    public function __construct(
        public AmalCategory $category,
        public array $rows,
    ) {}
}
