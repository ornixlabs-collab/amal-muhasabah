<?php

namespace Amal\SoftHaptics\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static bool play(string $style) tick | select | success | celebrate
 *
 * @see \Amal\SoftHaptics\SoftHaptics
 */
class SoftHaptics extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Amal\SoftHaptics\SoftHaptics::class;
    }
}
