<?php

namespace App\Data;

/**
 * Scheduled days in a row an amal was done: the run that is still going
 * (today may still be open) and the longest run ever.
 */
final readonly class Streak
{
    public function __construct(
        public int $current,
        public int $best,
    ) {}
}
