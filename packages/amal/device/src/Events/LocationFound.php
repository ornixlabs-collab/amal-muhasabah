<?php

namespace Amal\Device\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Native\Mobile\Events\Contracts\DispatchableFromNative;

class LocationFound implements DispatchableFromNative
{
    use Dispatchable;

    public function __construct(
        public float $latitude,
        public float $longitude,
    ) {}
}
