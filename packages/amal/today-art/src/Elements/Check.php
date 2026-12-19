<?php

namespace Amal\TodayArt\Elements;

/**
 * Round tick that draws itself.
 * A round tick; on draws the mark.
 */
class Check extends Drawing
{
    protected const ATTRIBUTES = [
        'on' => 'bool',
        'color' => 'string',
        'mark' => 'string',
        'outline' => 'string',
        'moving' => 'bool',
    ];

    protected string $type = 'amal_check';
}
