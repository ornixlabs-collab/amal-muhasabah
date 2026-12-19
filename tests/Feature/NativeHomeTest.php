<?php

use App\NativeComponents\Today;
use Illuminate\Support\Facades\Date;
use Native\Mobile\Testing\Native;

afterEach(fn () => Date::setTestNow());

it('opens on the today screen with the mihrab header', function () {
    expect(public_path('images/mihrab.png'))->toBeFile();

    Native::visit('/')
        ->assertScreen(Today::class)
        ->assertSee('আসসালামু আলাইকুম')
        ->assertSee('আমল মুহাসাবাহ')
        ->assertElement('image', fn (array $node): bool => ($node['ref'] ?? null) === 'mihrab-art'
            && ($node['props']['src'] ?? null) === public_path('images/mihrab.png')
            && ($node['props']['alt'] ?? null) === 'মিহরাব ও আট কোণা তারকার নকশা');
});

it('shows the gregorian date in bengali words and bengali digits', function () {
    Date::setTestNow(Date::create(2026, 12, 18, 9, 0, 0, 'Asia/Dhaka'));

    Native::visit('/')->assertSee('শুক্রবার, ১৮ ডিসেম্বর ২০২৬');
});

it('keeps the header emerald in both light and dark mode', function () {
    $light = config('native-ui.theme.light');
    $dark = config('native-ui.theme.dark');

    Native::visit('/')
        ->assertElement('column', fn (array $node): bool => ($node['ref'] ?? null) === 'mihrab-header'
            && ($node['style']['bg_color'] ?? null) === $light['header']
            && ($node['props']['dark_bg_color'] ?? null) === $dark['header']
            && ($node['style']['border_color'] ?? null) === $light['gold']);
});

it('uses the journal palette for the page and cards', function () {
    $light = config('native-ui.theme.light');

    expect($light['background'])->toBe('#FBF8F0')
        ->and($light['primary'])->toBe('#0D4A3A')
        ->and($light['gold'])->toBe('#B8913A')
        ->and(config('native-ui.theme.dark.background'))->toBe('#0A3A2E');

    Native::visit('/')
        ->assertElement('row', fn (array $node): bool => ($node['ref'] ?? null) === 'progress-card'
            && ($node['style']['bg_color'] ?? null) === $light['surface']
            && ($node['style']['border_color'] ?? null) === $light['line']);
});

it('bundles the bengali and arabic fonts the theme points at', function () {
    foreach (config('native-ui.fonts') as $token) {
        expect(resource_path("fonts/{$token}.ttf"))->toBeFile();
    }

    foreach (['HindSiliguri-Medium', 'HindSiliguri-SemiBold', 'HindSiliguri-Bold'] as $weight) {
        expect(resource_path("fonts/{$weight}.ttf"))->toBeFile();
    }
});

it('ships light and dark splash screens at the required size', function () {
    foreach (['splash.png', 'splash-dark.png'] as $file) {
        [$width, $height] = getimagesize(public_path($file));

        expect($width)->toBeGreaterThanOrEqual(1080)
            ->and($height)->toBeGreaterThanOrEqual(1920);
    }
});

it('keeps the header below the status bar since today hides the nav bar', function () {
    Native::visit('/')
        ->assertElement('scroll_view', fn (array $node): bool => ($node['ref'] ?? null) === 'today-screen'
            && ($node['layout']['safe_area'] ?? null) === 2); // 2 = top inset only
});
