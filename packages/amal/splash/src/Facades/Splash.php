<?php

namespace Amal\Splash\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static void keepStill(bool $still)
 *
 * @see \Amal\Splash\Splash
 */
class Splash extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Amal\Splash\Splash::class;
    }
}
