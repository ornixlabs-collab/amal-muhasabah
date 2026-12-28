<?php

namespace App\Support;

use App\Models\Setting;

/**
 * "Take a tour" over the real app. A card floats on each tab in turn with
 * a short summary; the parts of the page it talks about (its spots) stay
 * lit while the rest blurs and dims (TourSpot). Then it walks the key
 * Settings sections the same way, one tap per step. Where it stands is kept as a
 * setting, so every tab knows whether to show the card.
 */
final class AppTour
{
    /**
     * Each step: the tab it shows on, and the spot each point of
     * tour.steps.{key}.points talks about (null: nothing singled out).
     *
     * @var array<string, array{route: string, spots: list<?string>}>
     */
    public const STEPS = [
        'today' => ['route' => '/', 'spots' => ['header', 'amal', 'copy']],
        'week' => ['route' => '/week', 'spots' => ['grid', 'summary', 'muhasabah']],
        'goals' => ['route' => '/goals', 'spots' => ['niyyah', 'goals', 'review']],
        'achievements' => ['route' => '/achievements', 'spots' => ['badges', 'log', 'log']],
        'settings' => ['route' => '/settings', 'spots' => [null, null]],
        'prayer' => ['route' => '/settings', 'spots' => ['prayer', 'prayer', 'prayer']],
        'hijri' => ['route' => '/settings', 'spots' => ['prayer', 'prayer', 'prayer']],
        'look' => ['route' => '/settings', 'spots' => ['language', 'language', 'language']],
        'backup' => ['route' => '/settings', 'spots' => ['data', 'data', 'data']],
        'replay' => ['route' => '/settings', 'spots' => ['about', 'about']],
    ];

    /** Steps before this one sum up the pages; from here on, settings. */
    private const FIRST_SETTINGS_STEP = 5;

    private const STEP_SETTING = 'tour_step';

    private const OFF = -1;

    public static function step(): ?int
    {
        $step = Preferences::read(self::STEP_SETTING, self::OFF);

        return is_numeric($step) && (int) $step >= 0 && (int) $step < count(self::STEPS) ? (int) $step : null;
    }

    public static function isActive(): bool
    {
        return self::step() !== null;
    }

    /** Start from the first step; returns the tab to open. */
    public static function start(): string
    {
        Setting::put(self::STEP_SETTING, 0);

        return self::route(0);
    }

    /** Move on a step; returns the tab to open, or null when the tour is over. */
    public static function next(): ?string
    {
        $next = (self::step() ?? self::OFF) + 1;

        if ($next <= 0 || $next >= count(self::STEPS)) {
            self::stop();

            return null;
        }

        Setting::put(self::STEP_SETTING, $next);

        return self::route($next);
    }

    /** Step back; returns the tab to open. */
    public static function previous(): string
    {
        $previous = max((self::step() ?? 0) - 1, 0);
        Setting::put(self::STEP_SETTING, $previous);

        return self::route($previous);
    }

    public static function stop(): void
    {
        Setting::put(self::STEP_SETTING, self::OFF);
    }

    /**
     * What the card on $route shows, or null when the tour is off or on
     * another tab. Spots: every part of the page the step's points talk
     * about, lit together (empty: nothing singled out).
     *
     * @return array{key: string, spots: list<string>, step: int, total: int, isFirst: bool, isLast: bool, countLine: string}|null
     */
    public static function card(string $route): ?array
    {
        $step = self::step();

        if ($step === null || self::route($step) !== $route) {
            return null;
        }

        $key = array_keys(self::STEPS)[$step];
        $total = count(self::STEPS);

        return [
            'key' => $key,
            'spots' => array_values(array_unique(array_filter(self::spotsOf($step)))),
            'step' => $step,
            'total' => $total,
            'isFirst' => $step === 0,
            'isLast' => $step === $total - 1,
            'countLine' => __('tour.count', [
                'part' => __($step >= self::FIRST_SETTINGS_STEP ? 'tour.part_settings' : 'tour.part_pages'),
                'current' => BanglaNumber::digits($step + 1),
                'total' => BanglaNumber::digits($total),
            ]),
        ];
    }

    /**
     * @return list<?string>
     */
    private static function spotsOf(int $step): array
    {
        return array_values(self::STEPS)[$step]['spots'];
    }

    private static function route(int $step): string
    {
        return array_values(self::STEPS)[$step]['route'];
    }
}
