<?php

use App\Models\Setting;
use App\Support\AppTour;
use App\Support\TourSpot;
use Carbon\CarbonImmutable;
use Native\Mobile\Testing\Native;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-19 10:00', 'Asia/Dhaka'));
    Setting::put('onboarded', true);
});

/** Start the tour and move on to a step. */
function tourTo(string $key): void
{
    AppTour::start();
    while ((array_keys(AppTour::STEPS)[AppTour::step()] ?? null) !== $key) {
        AppTour::next();
    }
}

function nodeOpacity(?array $node): float
{
    return (float) ($node['props']['opacity'] ?? $node['style']['opacity'] ?? 1);
}

function nodeBlur(?array $node): float
{
    return (float) ($node['props']['blur'] ?? $node['style']['blur'] ?? 0);
}

it('starts the tour on the real today tab from settings', function () {
    Native::visit('/settings')->tap('settings-tour')->assertReplacedWith('/');

    expect(AppTour::step())->toBe(0);
    Native::visit('/')->assertSee('আজ: প্রতিদিনের আমল')->assertSee('পাতাগুলো · ১/১০');
});

it('moves to the next step on every tap', function () {
    AppTour::start();

    Native::visit('/')->tap('tour-next')->assertReplacedWith('/week');
    Native::visit('/week')->assertSee('সপ্তাহ: সাত দিনের ছবি')->tap('tour-next')->assertReplacedWith('/goals');
    Native::visit('/goals')->assertSee('লক্ষ্য: নিয়ত ও লক্ষ্য')->tap('tour-next')->assertReplacedWith('/achievements');
    Native::visit('/achievements')->assertSee('অর্জন: ছোট-বড় সফলতা')->tap('tour-next')->assertReplacedWith('/settings');

    $screen = Native::visit('/settings')->assertSee('সেটিংস: অ্যাপ আপনার মতো');
    foreach (['নামাজ ও রিমাইন্ডার', 'হিজরি তারিখ সমন্বয়', 'চেহারা', 'ব্যাকআপ রাখুন', 'আবার ঘুরে দেখতে চাইলে'] as $title) {
        $screen->tap('tour-next');
        $screen = Native::visit('/settings')->assertSee($title);
    }

    $screen->assertSee('শুরু করি')->tap('tour-next');

    expect(AppTour::isActive())->toBeFalse()
        ->and(findNode(Native::visit('/settings')->tree(), 'tour-card'))->toBeNull();
});

it('lights every part the step talks about and blurs the rest', function () {
    tourTo('week');

    $tree = Native::visit('/week')->tree();

    expect(nodeBlur(findNode($tree, 'enter-0')))->toBe(TourSpot::BLUR)
        ->and(nodeOpacity(findNode($tree, 'enter-0')))->toBeLessThan(0.5)
        ->and(nodeBlur(findNode($tree, 'enter-1')))->toBe(0.0)
        ->and(nodeBlur(findNode($tree, 'enter-2')))->toBe(0.0)
        ->and(nodeBlur(findNode($tree, 'enter-grid')))->toBe(0.0);
});

it('leaves the page untouched without a tour', function () {
    $tree = Native::visit('/')->tree();

    expect(nodeBlur(findNode($tree, 'today-header')))->toBe(0.0)
        ->and(nodeBlur(findNode($tree, 'enter-edit')))->toBe(0.0)
        ->and(findNode($tree, 'tour-room'))->toBeNull();
});

it('scrolls settings to the lit section, rings it in gold and blurs the others', function () {
    tourTo('backup');

    $tree = Native::visit('/settings')->tree();

    expect(json_encode(findNode($tree, 'settings-screen')['props'] ?? []))->toContain('"auto_scroll_to":5')
        ->and(findNode($tree, 'settings-data')['style']['border_width'])->toEqual(2)
        ->and(findNode($tree, 'settings-prayer')['style']['border_width'])->toEqual(1)
        ->and(nodeBlur(findNode($tree, 'enter-0')))->toBe(TourSpot::BLUR)
        ->and(nodeBlur(findNode($tree, 'enter-4')))->toBe(0.0)
        ->and(findNode($tree, 'tour-room'))->not->toBeNull();
});

it('lights the prayer group, which holds the alarm row, for the prayer step', function () {
    tourTo('prayer');

    $tree = Native::visit('/settings')->tree();

    expect(json_encode(findNode($tree, 'settings-screen')['props'] ?? []))->toContain('"auto_scroll_to":1')
        ->and(nodeBlur(findNode($tree, 'enter-0')))->toBe(0.0)
        ->and(nodeBlur(findNode($tree, 'enter-1')))->toBe(TourSpot::BLUR)
        ->and(nodeBlur(findNode($tree, 'enter-2')))->toBe(TourSpot::BLUR);
});

it('steps back to the previous tab, and skips out', function () {
    tourTo('week');

    Native::visit('/week')->tap('tour-back')->assertReplacedWith('/');
    expect(AppTour::step())->toBe(0);

    Native::visit('/')->tap('tour-skip');
    expect(AppTour::isActive())->toBeFalse();
});

it('sends someone still setting up back to the welcome when the tour ends', function () {
    Setting::query()->where('key', 'onboarded')->delete();
    AppTour::start();

    Native::visit('/')->assertSee('আজ: প্রতিদিনের আমল')->tap('tour-skip')->assertReplacedWith('/welcome');
});

it('names a spot for every point of every step, in both languages', function () {
    foreach (['bn', 'en'] as $locale) {
        app()->setLocale($locale);
        foreach (AppTour::STEPS as $key => $step) {
            expect(__("tour.steps.{$key}.title"))->not->toBe("tour.steps.{$key}.title")
                ->and(__("tour.steps.{$key}.points"))->toBeArray()->toHaveCount(count($step['spots']));
        }
    }
});
