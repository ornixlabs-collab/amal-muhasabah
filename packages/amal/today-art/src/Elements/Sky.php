<?php

namespace Amal\TodayArt\Elements;

/**
 * The sky over the day: the sun's path from Fajr to Maghrib, the moon's path
 * from Maghrib to Fajr, and a blended switch between them.
 *
 * sun:     marks on the day path, "name:place,…" (place 0..1, Isha at 2 on the horizon)
 * moon:    marks on the night path, "name:place,…"
 * at:      place of the sun or moon on the active path; left out on a past day
 * blocked: prohibited stretches on the day path, "from:to:active,…"
 * next:    name of the next prayer
 * names:   shown names, "name=text|…"
 */
class Sky extends Drawing
{
    protected const ATTRIBUTES = [
        'night' => 'bool',
        'sun' => 'string',
        'moon' => 'string',
        'at' => 'float',
        'blocked' => 'string',
        'next' => 'string',
        'names' => 'string',
        'ground' => 'string',
        'moving' => 'bool',
    ];

    protected string $type = 'amal_sky';
}
