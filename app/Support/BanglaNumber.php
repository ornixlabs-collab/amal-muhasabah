<?php

namespace App\Support;

/**
 * Formats numbers for user-facing text in the app language: Bengali digits
 * (০-৯) in Bengali, western digits otherwise.
 */
final class BanglaNumber
{
    private const WESTERN_DIGITS = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    private const BENGALI_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    /**
     * In Bengali, replace western digits with Bengali digits, leaving
     * everything else as is. Other languages get the text unchanged.
     */
    public static function digits(int|float|string $value): string
    {
        if (app()->getLocale() !== 'bn') {
            return (string) $value;
        }

        return str_replace(self::WESTERN_DIGITS, self::BENGALI_DIGITS, (string) $value);
    }

    /**
     * Turn Bengali digits (e.g. from a Bengali keyboard) into western digits
     * so numeric validation and casting work.
     */
    public static function toWestern(string $value): string
    {
        return str_replace(self::BENGALI_DIGITS, self::WESTERN_DIGITS, $value);
    }

    /**
     * Format a 0..1 ratio as a whole percentage, clamped to 0-100.
     */
    public static function percent(float $ratio): string
    {
        $clamped = max(0.0, min(1.0, $ratio));

        return self::digits((int) round($clamped * 100)).'%';
    }

    /**
     * Format "done/total", e.g. ৩/৫ in Bengali.
     */
    public static function fraction(int $done, int $total): string
    {
        return self::digits($done).'/'.self::digits($total);
    }
}
