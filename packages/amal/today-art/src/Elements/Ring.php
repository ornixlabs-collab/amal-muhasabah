<?php

namespace Amal\TodayArt\Elements;

/**
 * Round progress.
 * value: 0..1. fill: colour of the disc inside, if any.
 */
class Ring extends Drawing
{
    protected const ATTRIBUTES = [
        'value' => 'float',
        'stroke' => 'float',
        'color' => 'string',
        'track' => 'string',
        'fill' => 'string',
        'moving' => 'bool',
    ];

    protected string $type = 'amal_ring';
}
