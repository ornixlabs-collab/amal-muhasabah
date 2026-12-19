<?php

namespace Amal\TodayArt\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static bool update(array $data)
 *
 * @see \Amal\TodayArt\HomeWidgets
 */
class HomeWidgets extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Amal\TodayArt\HomeWidgets::class;
    }
}
