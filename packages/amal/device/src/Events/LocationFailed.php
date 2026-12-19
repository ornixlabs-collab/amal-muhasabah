<?php

namespace Amal\Device\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Native\Mobile\Events\Contracts\DispatchableFromNative;

/** reason: denied (no permission), off (location turned off) or none (no fix). */
class LocationFailed implements DispatchableFromNative
{
    use Dispatchable;

    public function __construct(
        public string $reason = 'none',
    ) {}
}
