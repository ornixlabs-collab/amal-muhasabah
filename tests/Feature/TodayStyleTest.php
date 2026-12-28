<?php

use App\Enums\AmalCategory;
use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Models\Setting;
use App\NativeComponents\Today;
use App\Services\BackupService;
use App\Services\HijriCalendar;
use App\Support\AmalIcon;
use App\Support\AppLocale;
use App\Support\BanglaNumber;
use App\Support\TodayStyle;
use Carbon\CarbonImmutable;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Icon\Svg\SvgParser;
use Native\Mobile\Testing\Native;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-22 10:00', 'Asia/Dhaka'));
});

dataset('styles', TodayStyle::SUPPORTED);

function seeded(string $key): AmalItem
{
    return AmalItem::query()->where('key', $key)->firstOrFail();
}

/** Refs of every node below (and including) the given one. */
function refsIn(?array $node): array
{
    return array_merge(
        array_filter([$node['ref'] ?? null]),
        ...array_map(refsIn(...), $node['children'] ?? []),
    );
}

it('starts with the arc and falls back to it for an unknown saved style', function () {
    expect(TodayStyle::current())->toBe(TodayStyle::ARC);

    Setting::put(TodayStyle::SETTING, 'sideways');
    expect(TodayStyle::current())->toBe(TodayStyle::ARC);
});

it('lets the user pick the look in settings', function () {
    Native::visit('/settings')->tap('open-today-style')->assertNavigatedTo('/settings/choose/today');

    Native::visit('/settings/choose/today')
        ->assertSee(__('app.today_style_hints.arc'))
        ->tap('today-style-star')
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'today-style-star'
            && str_contains($node['props']['a11y_label'] ?? '', __('amal.today.selected')))
        ->call('choose', 9);

    expect(TodayStyle::current())->toBe(TodayStyle::STAR);
});

it('keeps the look a choice of this phone, out of a restored backup', function () {
    $device = (new ReflectionClass(BackupService::class))->getConstant('DEVICE_SETTINGS');

    expect($device)->toContain(TodayStyle::SETTING);
});

it('draws an accessible page for today and for a past day', function (string $style) {
    TodayStyle::set($style);

    $screen = Native::test(Today::class);
    $screen->assertAccessible();
    $screen->tap('day-previous')->assertSee(__('amal.today.back_to_today'))->assertAccessible();
    $screen->tap('day-today')->assertDontSee(__('amal.today.back_to_today'));
})->with('styles');

it('draws an accessible page when the list is empty', function (string $style) {
    AmalItem::query()->delete();
    TodayStyle::set($style);

    Native::test(Today::class)->assertSee(__('amal.today.nothing_due'))->assertAccessible();
})->with('styles');

it('never uses one ref twice', function (string $style) {
    TodayStyle::set($style);

    $screen = Native::visit('/')->tap('amal-'.seeded('fajr')->id);
    $refs = array_values(refsIn($screen->tree()));

    expect(array_keys(array_filter(array_count_values($refs), fn (int $count): bool => $count > 1)))->toBe([]);
})->with('styles');

it('ticks a prayer and undoes it', function (string $style) {
    TodayStyle::set($style);
    $fajr = seeded('fajr');
    $done = fn (): bool => DailyLog::where('amal_item_id', $fajr->id)->where('done', true)->exists();

    $screen = Native::visit('/')->tap("amal-{$fajr->id}");
    expect($done())->toBeTrue();

    $screen->tap("amal-{$fajr->id}");
    expect($done())->toBeFalse();
})->with('styles');

it('shows a skeleton in the chosen look', function (string $style, string $element) {
    TodayStyle::set($style);
    $bridge = Native::fakeBridge();

    Native::visit('/');

    expect(json_encode($bridge->publishes[0]))->toContain('"skeleton"')->toContain($element);
})->with([
    [TodayStyle::ARC, 'amal_sky'],
    [TodayStyle::TIMELINE, 'amal_status_bar'],
    [TodayStyle::STAR, 'amal_star'],
]);

it('keeps the drawings still when motion is reduced', function () {
    $moving = fn (): bool => findNodeOfType(Native::visit('/')->tree(), 'amal_sky')['props']['moving'];

    expect($moving())->toBeTrue();
    config(['amal.motion.reduce_motion' => true]);
    expect($moving())->toBeFalse();
});

function findNodeOfType(array $node, string $type): ?array
{
    if ($node['type'] === $type) {
        return $node;
    }

    foreach ($node['children'] ?? [] as $child) {
        if ($found = findNodeOfType($child, $type)) {
            return $found;
        }
    }

    return null;
}

it('shows no sun over a past day', function () {
    $sky = fn ($screen): array => findNodeOfType($screen->tree(), 'amal_sky')['props'];

    $screen = Native::visit('/');
    expect($sky($screen))->toHaveKey('at');

    $screen->tap('day-previous');
    expect($sky($screen))->not->toHaveKey('at');
});

it('shows the time of a prayer taken off the list, without a tick', function () {
    $asr = seeded('asr');
    $asr->delete();

    $refs = refsIn(Native::visit('/')->tree());

    expect($refs)->toContain('prayer-time-asr')->not->toContain("amal-{$asr->id}");
});

it('gives the user\'s own fard amal a row under the five prayers', function () {
    $own = AmalItem::factory()->create(['category' => AmalCategory::FardSalah, 'name' => 'জুমুআ']);

    expect(refsIn(findNode(Native::visit('/')->tree(), 'salah-card')))->toContain("amal-row-{$own->id}");
});

it('puts every amal on the timeline exactly once', function () {
    TodayStyle::set(TodayStyle::TIMELINE);
    $own = AmalItem::factory()->create(['category' => AmalCategory::Dhikr]);

    $tree = Native::visit('/')->tree();
    $timeline = array_filter(refsIn($tree), fn (string $ref): bool => preg_match('/^amal-\d+$/', $ref) === 1);
    TodayStyle::set(TodayStyle::ARC);
    $arc = array_filter(refsIn(Native::visit('/')->tree()), fn (string $ref): bool => preg_match('/^amal-\d+$/', $ref) === 1);

    expect(array_values($timeline))->toEqualCanonicalizing(array_values($arc))
        ->and(refsIn(findNode($tree, 'block-any')))->toContain("amal-{$own->id}");
});

it('turns a finished amal on the timeline into a small chip', function () {
    TodayStyle::set(TodayStyle::TIMELINE);
    $asr = seeded('asr');

    $screen = Native::visit('/');
    expect(refsIn($screen->tree()))->toContain("amal-row-{$asr->id}");

    $screen->tap("amal-{$asr->id}");
    expect(refsIn($screen->tree()))->toContain("amal-{$asr->id}")->not->toContain("amal-row-{$asr->id}");
});

it('opens a category of the star look in a sheet and closes it on a day change', function () {
    TodayStyle::set(TodayStyle::STAR);
    $tilawah = seeded('tilawah');

    Native::visit('/')
        ->assertSet('sheetOpen', false)
        ->tap('tile-quran')
        ->assertSet('sheetOpen', true)
        ->tap("amal-{$tilawah->id}")
        ->assertSet('sheetOpen', true)
        ->call('closeCategory')
        ->assertSet('sheetOpen', false)
        ->tap('tile-quran')
        ->call('previousDay')
        ->assertSet('sheetOpen', false)
        ->call('openCategory', 99)
        ->assertSet('sheetOpen', false);
});

it('ships every amal icon as a single-colour stroke svg', function () {
    $ui = ['chevron-left', 'chevron-right', 'map-pin', 'plus', 'square-pen', 'check', 'clock', 'infinity', 'users-round', 'fingerprint'];

    foreach ([...AmalIcon::all(), ...$ui] as $name) {
        $path = resource_path("icons/{$name}.svg");
        expect($path)->toBeFile()
            ->and(file_get_contents($path))->toContain('stroke="currentColor"')
            ->and(SvgParser::parse(file_get_contents($path), $path)->width())->toBe(24.0);
    }
});

it('has an icon for every seeded amal', function () {
    foreach (AmalItem::query()->whereNotNull('key')->get() as $item) {
        expect(AmalIcon::forItem($item))->not->toBe(AmalIcon::forCategory($item->category), $item->key);
    }
});

it('places each category icon under its bar by giving both the same width', function () {
    $card = findNode(Native::visit('/')->tree(), 'progress-card');
    $weights = array_map(
        fn (string $part): float => (float) explode(':', $part)[0],
        explode(';', findNode($card, 'progress-bars')['props']['parts']),
    );
    $icons = array_map(fn (array $node): float => (float) ($node['layout']['flex_grow'] ?? 0), end($card['children'])['children']);

    expect($icons)->toBe($weights);
});

it('joins the prayers of the timeline with a line down to the next one', function () {
    TodayStyle::set(TodayStyle::TIMELINE);

    $bottom = findNode(Native::visit('/')->tree(), 'line-fajr')['layout']['position'][2] ?? null;

    // The native side reads 0.0 as "not set"; -0.0 pins it to the bottom edge.
    expect($bottom)->not->toBeNull()->and(fdiv(1, $bottom))->toBe(-INF);
});

it('shows the time now and redraws when the minute changes', function (string $style) {
    TodayStyle::set($style);
    $this->travelTo(CarbonImmutable::parse('2026-12-22 10:05:20', 'Asia/Dhaka'));
    $polls = fn ($screen): array => array_keys(Closure::bind(fn () => $this->bladePollDeadlines, $screen->instance(), NativeComponent::class)());

    $screen = Native::visit('/')->wait(0.2);

    expect(findNode($screen->tree(), 'today-clock')['props']['text'])->toBe('১০:০৫')
        ->and($polls($screen))->toHaveCount(1)
        ->and($polls($screen)[0])->toBeGreaterThan(39_000)->toBeLessThanOrEqual(40_000);
})->with('styles');

it('says the part of the day before the clock and minutes after it', function (string $style, string $at, string $period) {
    TodayStyle::set($style);
    $this->travelTo(CarbonImmutable::parse("2026-12-22 {$at}", 'Asia/Dhaka'));

    $tree = Native::visit('/')->tree();

    expect(findNode($tree, 'today-clock-period')['props']['text'])->toBe($period)
        ->and(findNode($tree, 'today-clock-suffix')['props']['text'])->toBe('মিনিট');
})->with('styles')->with([
    'just after midnight' => ['00:08', 'রাত'],
    'before dawn ends' => ['05:10', 'ভোর'],
    'morning' => ['10:05', 'সকাল'],
    'midday' => ['13:30', 'দুপুর'],
    'afternoon' => ['16:00', 'বিকেল'],
    'dusk' => ['18:30', 'সন্ধ্যা'],
    'night' => ['21:00', 'রাত'],
]);

it('keeps the English clock as hours with AM or PM', function () {
    AppLocale::set('en');
    $this->travelTo(CarbonImmutable::parse('2026-12-22 00:08', 'Asia/Dhaka'));

    $tree = Native::visit('/')->tree();

    expect(findNode($tree, 'today-clock')['props']['text'])->toBe('12:08 AM')
        ->and(findNode($tree, 'today-clock-period'))->toBeNull();
});

it('shows no clock on a past day', function (string $style) {
    TodayStyle::set($style);

    expect(refsIn(Native::visit('/')->tap('day-previous')->tree()))->not->toContain('today-clock');
})->with('styles');

it('shows the hijri date under the location and the clock above the next prayer', function (string $style) {
    TodayStyle::set($style);

    $refs = array_values(refsIn(Native::visit('/')->tree()));

    expect(array_search('today-hijri', $refs))->toBe(array_search('today-location', $refs) + 2)
        ->and($refs)->not->toContain('today-date')
        // The clock's minutes word sits just after the time, then the next prayer.
        ->and(array_search('today-clock-suffix', $refs))->toBe(array_search('today-clock', $refs) + 1)
        ->and(array_search('prayer-next', $refs))->toBe(array_search('today-clock-suffix', $refs) + 2);
})->with('styles');

it('draws the moon of the hijri day with the night in words', function () {
    $day = app(HijriCalendar::class)->forDate(CarbonImmutable::parse('2026-12-22'));

    $screen = Native::visit('/')->assertSee($day->short())->assertSee(__('prayer.moon_night', ['nth' => BanglaNumber::ordinal($day->day)]));

    expect(findNodeOfType($screen->tree(), 'amal_moon')['props']['day'])->toEqual($day->day);
});

it('writes bengali ordinals the way they are read', function () {
    expect(array_map(BanglaNumber::ordinal(...), [1, 2, 3, 4, 5, 6, 10, 11, 29]))
        ->toBe(['১ম', '২য়', '৩য়', '৪র্থ', '৫ম', '৬ষ্ঠ', '১০ম', '১১তম', '২৯তম']);
});
