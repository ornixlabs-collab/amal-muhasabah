<?php

namespace Amal\TodayArt\Elements;

/**
 * The sky over the day: arc of prayers, sun or moon, mosque skyline.
 * nodes: comma-separated places of the prayers on the arc, 0..1.
 * at: place of the sun or moon, also how far the arc is lit; left out, the arc is fully lit and empty.
 */
class Sky extends Drawing
{
    protected const ATTRIBUTES = [
        'night' => 'bool',
        'nodes' => 'string',
        'at' => 'float',
        'ground' => 'string',
        'moving' => 'bool',
    ];

    protected string $type = 'amal_sky';
}
