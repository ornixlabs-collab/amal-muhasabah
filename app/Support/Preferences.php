<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

/**
 * The user's choices from Settings, kept in the settings table and applied
 * to config at boot, so code that reads config (motion, week start, sound,
 * haptics) follows them without knowing where they came from.
 */
final class Preferences
{
    public const THEMES = ['system', 'light', 'dark'];

    /** Looks of the Tahajjud alarm page; the first is the default. */
    public const ALARM_STYLES = ['mihrab', 'night', 'pulse'];

    public const WEEK_STARTS = [CarbonInterface::SATURDAY, CarbonInterface::SUNDAY, CarbonInterface::MONDAY];

    /** Setting key => [config key it drives, default]. */
    private const APPLIED = [
        'reduce_motion' => ['amal.motion.reduce_motion', false],
        'sound' => ['amal.celebration.sound', true],
        'haptics' => ['amal.haptics', true],
        'adhan' => ['amal.reminders.adhan', true],
        'week_start' => ['amal.week_starts_on', CarbonInterface::SATURDAY],
    ];

    /**
     * Push the saved choices into config. Safe on first launch, before the
     * settings table exists.
     */
    public static function apply(): void
    {
        foreach (self::APPLIED as $key => [$configKey, $default]) {
            config([$configKey => self::read($key, config($configKey, $default))]);
        }
    }

    public static function flag(string $key): bool
    {
        [$configKey, $default] = self::APPLIED[$key];

        return (bool) config($configKey, $default);
    }

    public static function setFlag(string $key, bool $on): void
    {
        [$configKey] = self::APPLIED[$key];
        Setting::put($key, $on);
        config([$configKey => $on]);
    }

    public static function weekStart(): int
    {
        return (int) config('amal.week_starts_on', CarbonInterface::SATURDAY);
    }

    public static function setWeekStart(int $day): void
    {
        $day = in_array($day, self::WEEK_STARTS, true) ? $day : CarbonInterface::SATURDAY;
        Setting::put('week_start', $day);
        config(['amal.week_starts_on' => $day]);
    }

    public static function theme(): string
    {
        $theme = self::read('theme', 'system');

        return in_array($theme, self::THEMES, true) ? $theme : 'system';
    }

    public static function setTheme(string $theme): void
    {
        Setting::put('theme', in_array($theme, self::THEMES, true) ? $theme : 'system');
    }

    public static function alarmStyle(): string
    {
        $style = self::read('alarm_style', self::ALARM_STYLES[0]);

        return in_array($style, self::ALARM_STYLES, true) ? $style : self::ALARM_STYLES[0];
    }

    public static function setAlarmStyle(string $style): void
    {
        Setting::put('alarm_style', in_array($style, self::ALARM_STYLES, true) ? $style : self::ALARM_STYLES[0]);
    }

    public static function read(string $key, mixed $default = null): mixed
    {
        try {
            return Setting::get($key, $default);
        } catch (QueryException $exception) {
            Log::info("Setting {$key} not readable yet; using the default.", ['error' => $exception->getMessage()]);

            return $default;
        }
    }
}
