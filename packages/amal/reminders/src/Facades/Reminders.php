<?php

namespace Amal\Reminders\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static bool sync(array $items, array $labels)
 * @method static array status()
 * @method static void requestPermission()
 * @method static void openSettings(string $target)
 * @method static array drain()
 * @method static bool playAdhan(string $adhan)
 * @method static void stopAdhan()
 * @method static void previewAlarm(array $item, array $labels)
 *
 * @see \Amal\Reminders\Reminders
 */
class Reminders extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Amal\Reminders\Reminders::class;
    }
}
