<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

/**
 * Look of the bottom bar: the classic full-width bar (default) or the
 * floating pill, chosen in Settings. Each is drawn natively by a presenter
 * of the amal/tab-bar plugin.
 */
final class TabStyle
{
    public const CLASSIC = 'classic';

    public const PILL = 'pill';

    public const SUPPORTED = [self::CLASSIC, self::PILL];

    private const SETTING = 'tab_style';

    /** Container key holding the style, so redraws (every keystroke) skip the database. */
    private const CACHE = 'amal.tab_style';

    public static function current(): string
    {
        $app = app();

        if (! $app->bound(self::CACHE)) {
            $app->instance(self::CACHE, self::resolve(self::saved()));
        }

        return $app->make(self::CACHE);
    }

    public static function set(string $style): void
    {
        $style = self::resolve($style);
        Setting::put(self::SETTING, $style);
        app()->instance(self::CACHE, $style);
    }

    /**
     * The native presenter registered by the amal/tab-bar plugin.
     */
    public static function presentation(): string
    {
        return 'amal:'.self::current();
    }

    /**
     * Colours for both modes, so the bar follows the system theme natively.
     *
     * @return array{font: string, light: array<string, string>, dark: array<string, string>}
     */
    public static function configuration(string $font): array
    {
        return [
            'font' => $font,
            'light' => config('amal.tab_bar.light'),
            'dark' => DarkTheme::tabBar(DarkTheme::current()),
        ];
    }

    private static function resolve(?string $style): string
    {
        return in_array($style, self::SUPPORTED, true) ? $style : self::CLASSIC;
    }

    private static function saved(): ?string
    {
        try {
            $saved = Setting::get(self::SETTING);
        } catch (QueryException $exception) {
            // First launch: the layout can render before the settings migration has run.
            Log::info('Tab style setting not readable yet; using classic.', ['error' => $exception->getMessage()]);

            return null;
        }

        return is_string($saved) ? $saved : null;
    }
}
