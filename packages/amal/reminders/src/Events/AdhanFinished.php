<?php

namespace Amal\Reminders\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Native\Mobile\Events\Contracts\DispatchableFromNative;

/** The adhan being listened to ended, or something else took over the sound. */
class AdhanFinished implements DispatchableFromNative
{
    use Dispatchable;

    public function __construct(
        public string $adhan = '',
    ) {}
}
