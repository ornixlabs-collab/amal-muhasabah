<?php

namespace Amal\TodayArt\Elements;

/**
 * Column that changes height smoothly.
 * Wrap content that grows or shrinks.
 */
class Glide extends Drawing
{
    protected const ATTRIBUTES = [
        'moving' => 'bool',
    ];

    protected string $type = 'amal_glide';
}
