<?php

namespace Amal\Device\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Native\Mobile\Events\Contracts\DispatchableFromNative;

/**
 * accuracy: metres, 0 when unknown. places: per language (bn, en) the "name"
 * and "address" there; empty without internet.
 */
class LocationFound implements DispatchableFromNative
{
    use Dispatchable;

    public function __construct(
        public float $latitude,
        public float $longitude,
        public float $accuracy = 0,
        public array $places = [],
    ) {}
}
