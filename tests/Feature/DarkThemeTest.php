<?php

use App\Models\Setting;
use App\Support\DarkTheme;
use App\Support\TabStyle;
use Native\Mobile\Edge\TailwindParser;
use Native\Mobile\Testing\Native;

/** WCAG relative luminance of a #RRGGBB colour. */
function luminanceOf(string $hex): float
{
    $channels = array_map(function (string $pair): float {
        $value = hexdec($pair) / 255;

        return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }, str_split(ltrim($hex, '#'), 2));

    return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
}

function contrastOf(string $a, string $b): float
{
    $lighter = max(luminanceOf($a), luminanceOf($b));
    $darker = min(luminanceOf($a), luminanceOf($b));

    return ($lighter + 0.05) / ($darker + 0.05);
}

it('starts on the garden look, which is the config dark block', function () {
    expect(DarkTheme::current())->toBe(DarkTheme::GARDEN)
        ->and(config('native-ui.theme.dark.background'))->toBe('#081C17');
});

it('keeps every text colour readable on its cards in every look', function (string $look) {
    $tokens = DarkTheme::palette($look);

    foreach (['on-surface', 'on-surface-variant', 'gold-ink', 'destructive', 'success'] as $text) {
        expect(contrastOf($tokens[$text], $tokens['surface']))->toBeGreaterThanOrEqual(4.5, "{$look}: {$text} on surface");
    }

    expect(contrastOf($tokens['on-surface-variant'], $tokens['surface-variant']))->toBeGreaterThanOrEqual(4.5)
        ->and(contrastOf($tokens['on-primary'], $tokens['primary']))->toBeGreaterThanOrEqual(4.5);
})->with(DarkTheme::SUPPORTED);

it('gives every look the same tokens as the light theme', function (string $look) {
    expect(array_keys(DarkTheme::palette($look)))->toEqualCanonicalizing(array_keys(config('native-ui.theme.light')));
})->with(DarkTheme::SUPPORTED);

it('shows the night colours in settings and switches the look live', function () {
    Setting::put('theme', 'dark');

    Native::visit('/settings')->wait(0.2)
        ->assertSee(__('settings.dark_theme'))
        ->assertSee(__('settings.dark_theme_hints.garden'))
        ->tap('dark-theme-predawn')
        ->assertSee(__('settings.dark_theme_hints.predawn'));

    expect(Setting::get(DarkTheme::SETTING))->toBe(DarkTheme::PREDAWN)
        ->and(config('native-ui.theme.dark.background'))->toBe('#08161D');
});

it('repaints classes already parsed with the old look', function () {
    expect(TailwindParser::parse('bg-theme-background')['dark']['bg'] ?? null)->toBe('#081C17');

    DarkTheme::set(DarkTheme::OUD);

    expect(TailwindParser::parse('bg-theme-background')['dark']['bg'] ?? null)->toBe('#14100C');
});

it('gives the bottom bar the chosen look', function () {
    DarkTheme::set(DarkTheme::MIDNIGHT);

    expect(TabStyle::configuration('AnekBangla-SemiBold')['dark'])
        ->toMatchArray(['bar' => '#070D18', 'capsule' => '#111B2C', 'active' => '#E8C989', 'page' => '#0A1220']);
});

it('hides the night colours while the app is always light', function () {
    Setting::put('theme', 'light');

    Native::visit('/settings')->wait(0.2)->assertDontSee(__('settings.dark_theme'));
});
