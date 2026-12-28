<?php

use App\NativeComponents\Today;
use App\Services\HijriCalendar;
use App\Services\PrayerTimeService;
use App\Support\TodayStyle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Native\Mobile\Testing\Native;

afterEach(fn () => Date::setTestNow());

it('opens on the today screen with the sky over the day', function () {
    Native::visit('/')
        ->assertScreen(Today::class)
        ->assertSee('আসসালামু আলাইকুম')
        ->assertElement('amal_sky', fn (array $node): bool => isset($node['props']['sun'], $node['props']['moon'], $node['props']['at'], $node['props']['names']));
});

it('turns the clock red and names a strict prohibited time in the countdown line', function () {
    $sunrise = app(PrayerTimeService::class)->forDate(CarbonImmutable::parse('2026-12-22', 'Asia/Dhaka'))->at('sunrise');
    Date::setTestNow($sunrise->addMinutes(5));

    $page = Native::visit('/')->assertSee(__('prayer.prohibited.short'));

    $page->assertElement('text', fn (array $node): bool => ($node['ref'] ?? null) === 'today-clock' && str_contains(json_encode($node), 'FF7466'));
});

it('shows the hijri date under the location, without the gregorian date', function () {
    Date::setTestNow(Date::create(2026, 12, 18, 9, 0, 0, 'Asia/Dhaka'));
    $hijri = app(HijriCalendar::class)->forDate(CarbonImmutable::parse('2026-12-18'))->short();

    $refs = array_values(refsInTree(Native::visit('/')->assertSee($hijri)->assertDontSee('শুক্রবার, ১৮ ডিসেম্বর ২০২৬')->tree()));

    expect(array_search('today-hijri', $refs))->toBeGreaterThan(array_search('today-location', $refs));
});

function refsInTree(array $node): array
{
    return array_merge(array_filter([$node['ref'] ?? null]), ...array_map(refsInTree(...), $node['children'] ?? []));
}

it('keeps the header emerald in both light and dark mode', function () {
    $light = config('native-ui.theme.light');
    $dark = config('native-ui.theme.dark');

    TodayStyle::set(TodayStyle::TIMELINE);

    Native::visit('/')
        ->assertElement('column', fn (array $node): bool => ($node['ref'] ?? null) === 'today-header'
            && ($node['style']['bg_color'] ?? null) === $light['header']
            && ($node['props']['dark_bg_color'] ?? null) === $dark['header']);
});

it('uses the journal palette for the page and cards', function () {
    $light = config('native-ui.theme.light');

    expect($light['background'])->toBe('#FBF8F0')
        ->and($light['primary'])->toBe('#0D4A3A')
        ->and($light['gold'])->toBe('#B8913A')
        ->and(config('native-ui.theme.dark.background'))->toBe('#081C17');

    Native::visit('/')
        ->assertElement('column', fn (array $node): bool => ($node['ref'] ?? null) === 'progress-card'
            && ($node['style']['bg_color'] ?? null) === $light['surface']
            && ($node['style']['border_color'] ?? null) === $light['line']);
});

it('bundles the bengali and arabic fonts the theme points at', function () {
    foreach (config('native-ui.fonts') as $token) {
        expect(resource_path("fonts/{$token}.ttf"))->toBeFile();
    }

    foreach (['AnekBangla-Medium', 'AnekBangla-SemiBold', 'AnekBangla-Bold'] as $weight) {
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
    $hasTopInset = fn (array $node, string $ref): bool => ($node['ref'] ?? null) === $ref
        && ($node['layout']['safe_area'] ?? null) === 2; // 2 = top inset only

    Native::visit('/')->assertElement('column', fn (array $node): bool => $hasTopInset($node, 'today-top'));

    TodayStyle::set(TodayStyle::STAR);
    Native::visit('/')->assertElement('scroll_view', fn (array $node): bool => $hasTopInset($node, 'today-screen'));
});
