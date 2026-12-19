<?php

namespace App\Support;

use App\Models\DailyLog;
use App\Models\Setting;

/**
 * First-launch welcome: whether it is still due, and the name it asks for
 * (used in Today's greeting).
 */
final class Onboarding
{
    private const DONE = 'onboarded';

    private const NAME = 'user_name';

    public const NAME_MAX = 40;

    /**
     * A fresh install only: someone already logging amal (an install from
     * before onboarding existed, or a restored backup) is never sent back.
     */
    public static function isDue(): bool
    {
        return ! (bool) Preferences::read(self::DONE, false) && ! DailyLog::query()->exists();
    }

    public static function complete(): void
    {
        Setting::put(self::DONE, true);
    }

    public static function name(): string
    {
        return (string) Preferences::read(self::NAME, '');
    }

    public static function setName(string $name): void
    {
        $clean = mb_substr(trim(preg_replace('/\s+/u', ' ', $name) ?? ''), 0, self::NAME_MAX);

        Setting::put(self::NAME, $clean);
    }

    public static function greeting(): string
    {
        $name = self::name();

        return $name === '' ? __('app.greeting') : __('app.greeting_named', ['name' => $name]);
    }
}
