<?php

namespace App\Support\Prayer;

use App\Models\Setting;
use App\Support\BanglaNumber;
use App\Support\Preferences;

/**
 * Where prayer times are calculated for: a district from config/districts.php
 * (default Dhaka) or a GPS fix from the device.
 */
final class PrayerLocation
{
    public const DEFAULT_DISTRICT = 'dhaka';

    private const SETTING = 'prayer_location';

    /** A fix further than this from every district headquarters is outside Bangladesh. */
    private const NEAR_KM = 75;

    private const KM_PER_DEGREE = 111.32;

    /**
     * @return array{source: string, district: ?string, lat: float, lng: float, names?: array<string, string>}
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
                'names' => (array) ($saved['names'] ?? []),
            ];
        }

        return self::fromDistrict(self::DEFAULT_DISTRICT);
    }

    /** The district, or the place GPS found. */
    public static function label(): string
    {
        $location = self::current();

        if ($location['source'] === 'district' && $location['district'] !== null) {
            return self::districtName($location['district']);
        }

        return self::describe($location['lat'], $location['lng'], $location['names'] ?? []);
    }

    /**
     * "মিরপুর, ঢাকা" when the place has a name, "ঢাকা (জিপিএস)" for the nearest
     * district when it was found offline, else the coordinates.
     *
     * @param  array<string, string>  $names  per language
     */
    public static function describe(float $lat, float $lng, array $names): string
    {
        $names = array_filter($names);

        if ($names !== []) {
            return $names[app()->getLocale()] ?? reset($names);
        }

        $nearest = self::nearestDistrict($lat, $lng);

        return __('prayer.gps_location', ['place' => $nearest !== null ? self::districtName($nearest) : self::coordinates($lat, $lng)]);
    }

    public static function coordinates(float $lat, float $lng, int $decimals = 2): string
    {
        return BanglaNumber::digits(sprintf("%.{$decimals}f, %.{$decimals}f", $lat, $lng));
    }

    public static function setDistrict(string $key): void
    {
        if (config("districts.{$key}") !== null) {
            Setting::put(self::SETTING, self::fromDistrict($key));
        }
    }

    /**
     * @param  array<string, string>  $names  what the place is called, per language
     */
    public static function setCoordinates(float $lat, float $lng, array $names = []): void
    {
        if (abs($lat) > 90 || abs($lng) > 180) {
            return;
        }

        Setting::put(self::SETTING, [
            'source' => 'gps',
            'district' => null,
            'lat' => round($lat, 4),
            'lng' => round($lng, 4),
            'names' => array_filter($names),
        ]);
    }

    public static function districtName(string $key): string
    {
        $district = config("districts.{$key}");

        return $district[app()->getLocale() === 'bn' ? 'bn' : 'en'] ?? $key;
    }

    /**
     * The district whose headquarters is closest, found on the device so the
     * position never leaves it. Close to a border it can be the neighbour.
     */
    private static function nearestDistrict(float $lat, float $lng): ?string
    {
        $distances = array_map(
            fn (array $district): float => self::KM_PER_DEGREE * hypot(
                $district['lat'] - $lat,
                ($district['lng'] - $lng) * cos(deg2rad($lat)),
            ),
            config('districts'),
        );
        $closest = min($distances);

        return $closest <= self::NEAR_KM ? array_search($closest, $distances, true) : null;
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
