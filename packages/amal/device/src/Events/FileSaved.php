<?php

namespace Amal\Device\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Native\Mobile\Events\Contracts\DispatchableFromNative;

/** saved: false when the copy failed; nothing is sent when the user cancels. */
class FileSaved implements DispatchableFromNative
{
    use Dispatchable;

    public function __construct(
        public bool $saved = false,
        public string $name = '',
    ) {}
}
