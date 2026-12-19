<?php

namespace Amal\TodayArt\Elements;

/**
 * The moon of a Hijri day between gold hairlines and stars.
 * day: 1..30. lit, dark, gold: "#light|#dark" pairs.
 */
class Moon extends Drawing
{
    protected const ATTRIBUTES = [
        'day' => 'float',
        'lit' => 'string',
        'dark' => 'string',
        'gold' => 'string',
        'moving' => 'bool',
    ];

    protected string $type = 'amal_moon';
}
