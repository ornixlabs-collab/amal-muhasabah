<?php

namespace Amal\Device\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Native\Mobile\Events\Contracts\DispatchableFromNative;

/** path: a private copy of the picked document, readable by PHP. */
class FilePicked implements DispatchableFromNative
{
    use Dispatchable;

    public function __construct(
        public string $path,
        public string $name = '',
    ) {}
}
