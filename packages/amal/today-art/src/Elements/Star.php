<?php

namespace Amal\TodayArt\Elements;

/**
 * Eight-pointed star that fills with gold.
 * value: 0..1, how high the gold stands.
 */
class Star extends Drawing
{
    protected const ATTRIBUTES = [
        'value' => 'float',
        'moving' => 'bool',
    ];

    protected string $type = 'amal_star';
}
