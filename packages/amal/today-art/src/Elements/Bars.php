<?php

namespace Amal\TodayArt\Elements;

/**
 * One or more progress bars side by side.
 * parts: "weight:value:colour:track" joined by ";", value 0..1.
 */
class Bars extends Drawing
{
    protected const ATTRIBUTES = [
        'parts' => 'string',
        'moving' => 'bool',
    ];

    protected string $type = 'amal_bars';
}
