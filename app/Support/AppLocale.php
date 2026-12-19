<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

/**
 * The app language: Bengali (default) or English, saved in settings.
 */
final class AppLocale
{
    public const SUPPORTED = ['bn', 'en'];

    private const SETTING = 'locale';

    public static function current(): string
    {
        return app()->getLocale();
    }

    /**
     * Use the saved language, falling back to config('app.locale').
     */
    public static function apply(): void
    {
        app()->setLocale(self::resolve(self::saved()));
    }

    /**
     * Switch now and remember the choice.
     */
    public static function set(string $locale): void
    {
        $locale = self::resolve($locale);
        Setting::put(self::SETTING, $locale);
        app()->setLocale($locale);
    }

    public static function resolve(?string $locale): string
    {
        return in_array($locale, self::SUPPORTED, true)
            ? $locale
            : (string) config('app.locale', 'bn');
    }

    private static function saved(): ?string
    {
        try {
            $saved = Setting::get(self::SETTING);
        } catch (QueryException $exception) {
            // First launch: boot can run before the settings migration has.
            Log::info('Language setting not readable yet; using the default.', ['error' => $exception->getMessage()]);

            return null;
        }

        return is_string($saved) ? $saved : null;
    }
}
