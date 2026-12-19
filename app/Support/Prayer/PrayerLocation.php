<?php

namespace App\Support\Prayer;

use App\Models\Setting;
use App\Support\Preferences;

/**
 * Where prayer times are calculated for: a district from config/districts.php
 * (default Dhaka) or a GPS fix from the device.
 */
final class PrayerLocation
{
    public const DEFAULT_DISTRICT = 'dhaka';

    private const SETTING = 'prayer_location';

    /**
     * @return array{source: string, district: ?string, lat: float, lng: float}
     */
    public static function current(): array
    {
        $saved = Preferences::read(self::SETTING);

        if (is_array($saved) && isset($saved['lat'], $saved['lng'])) {
            return [
                'source' => (string) ($saved['source'] ?? 'gps'),
                'district' => $saved['district'] ?? null,
                'lat' => (float) $saved['lat'],
                'lng' => (float) $saved['lng'],
            ];
        }

        return self::fromDistrict(self::DEFAULT_DISTRICT);
    }

    /** "ঢাকা" for a district, "জিপিএস অবস্থান" for a GPS fix. */
    public static function label(): string
    {
        $location = self::current();

        if ($location['source'] === 'district' && $location['district'] !== null) {
            return self::districtName($location['district']);
        }

        return __('prayer.gps_location');
    }

    public static function setDistrict(string $key): void
    {
        if (config("districts.{$key}") !== null) {
            Setting::put(self::SETTING, self::fromDistrict($key));
        }
    }

    public static function setCoordinates(float $lat, float $lng): void
    {
        if (abs($lat) > 90 || abs($lng) > 180) {
            return;
        }

        Setting::put(self::SETTING, ['source' => 'gps', 'district' => null, 'lat' => round($lat, 4), 'lng' => round($lng, 4)]);
    }

    public static function districtName(string $key): string
    {
        $district = config("districts.{$key}");

        return $district[app()->getLocale() === 'bn' ? 'bn' : 'en'] ?? $key;
    }

    /**
     * @return array{source: string, district: string, lat: float, lng: float}
     */
    private static function fromDistrict(string $key): array
    {
        $district = config("districts.{$key}") ?? config('districts.'.self::DEFAULT_DISTRICT);

        return ['source' => 'district', 'district' => $key, 'lat' => (float) $district['lat'], 'lng' => (float) $district['lng']];
    }
}
