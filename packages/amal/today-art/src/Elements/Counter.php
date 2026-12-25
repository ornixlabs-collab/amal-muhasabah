<?php

namespace Amal\TodayArt\Elements;

/**
 * The adhkar tap counter: beads or an arc around a gold disc, a ripple
 * and a rolling number on each count, a tick and a star at the target.
 */
class Counter extends Drawing
{
    protected const ATTRIBUTES = [
        'count' => 'float',
        'target' => 'float',
        'label' => 'string',
        'gold' => 'string',
        'deep' => 'string',
        'ink' => 'string',
        'finished' => 'string',
        'mark' => 'string',
        'line' => 'string',
        'moving' => 'bool',
    ];

    protected string $type = 'amal_counter';
}
