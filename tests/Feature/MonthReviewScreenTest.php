<?php

use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Models\MonthlyReflection;
use Carbon\CarbonImmutable;
use Native\Mobile\Testing\Native;

beforeEach(function () {
    AmalItem::query()->delete();
    $this->travelTo(CarbonImmutable::parse('2026-12-25 20:00', 'Asia/Dhaka'));
    Native::fakeBridge()->respondTo('SoftHaptics.Play', ['played' => true]);
});

function reviewRef(string $ref): Closure
{
    return fn (array $node): bool => ($node['ref'] ?? null) === $ref;
}

it('shows one bar per journal week of the month that rises in', function () {
    $fajr = AmalItem::factory()->create();
    DailyLog::factory()->for($fajr, 'item')->create(['date' => '2026-12-20', 'done' => true]);

    $screen = Native::visit('/review/2026-12')
        ->assertNavTitle('মাসিক পর্যালোচনা')
        ->assertTabBarHidden()
        ->assertSee('ডিসেম্বর ২০২৬')
        ->assertElement('column', reviewRef('week-bar-0'))
        ->assertElement('column', reviewRef('week-bar-3'))
        ->assertMissingElement('column', reviewRef('week-bar-4'))
        ->assertElement('rect', fn (array $node): bool => ($node['props']['opacity'] ?? null) == 0);

    $screen->wait(0.2)
        ->assertMissingElement('rect', fn (array $node): bool => isset($node['props']['opacity']) && $node['props']['opacity'] == 0);
});

it('moves between months but never past this one', function () {
    $fajr = AmalItem::factory()->create();
    DailyLog::factory()->for($fajr, 'item')->create(['date' => '2026-10-05', 'done' => true]);

    Native::visit('/review/2026-12')
        ->assertMissingElement('pressable', reviewRef('month-next'))
        ->tap('month-previous')
        ->assertSet('month', '2026-11')
        ->assertSee('নভেম্বর ২০২৬')
        ->tap('month-next')
        ->assertSet('month', '2026-12');

    Native::visit('/review/2026-10')->tap('month-current')->assertSet('month', '2026-12');
    Native::visit('/review/2027-03')->assertSet('month', '2026-12');
    Native::visit('/review/2026-11')->call('onSwipe', 'left')->assertSet('month', '2026-12');
});

it('shows streaks, the most consistent amal and a category heatmap', function () {
    $fajr = AmalItem::factory()->create(['name' => 'ফজর']);
    AmalItem::factory()->create(['name' => 'দুহা']);
    foreach (['2026-12-21', '2026-12-22', '2026-12-23', '2026-12-24', '2026-12-25'] as $date) {
        DailyLog::factory()->for($fajr, 'item')->create(['date' => $date, 'done' => true]);
    }

    Native::visit('/review/2026-12')
        ->assertSee('চলমান ধারাবাহিকতা')
        ->assertSee('৫ দিন টানা')
        ->assertSee('সবচেয়ে নিয়মিত')
        ->assertElement('column', reviewRef('month-heatmap'))
        ->assertSee('স১');
});

it('saves end-of-month notes', function () {
    AmalItem::factory()->create();

    Native::visit('/review/2026-12')
        ->set('notes', 'আলহামদুলিল্লাহ, ভালো মাস')
        ->tap('notes-save')
        ->wait(0.2)
        ->assertSee('নোট সংরক্ষিত হয়েছে');

    expect(MonthlyReflection::sole()->notes)->toBe('আলহামদুলিল্লাহ, ভালো মাস');
});

it('is accessible', function () {
    AmalItem::factory()->create();

    Native::visit('/review/2026-12')->wait(0.3)->assertAccessible();
});

it('keeps unsaved notes when the month changes', function () {
    $fajr = AmalItem::factory()->create();
    DailyLog::factory()->for($fajr, 'item')->create(['date' => '2026-11-10', 'done' => true]);

    Native::visit('/review/2026-12')
        ->set('notes', 'লেখা চলছে')
        ->tap('month-previous')
        ->assertSet('month', '2026-11')
        ->assertSet('notes', '')
        ->tap('month-next')
        ->assertSet('notes', 'লেখা চলছে');

    expect(MonthlyReflection::query()->whereDate('month', '2026-12-01')->value('notes'))->toBe('লেখা চলছে');
});

it('only swipes on the month header, not over the notes', function () {
    AmalItem::factory()->create();

    Native::visit('/review/2026-12')
        ->assertElement('gesture_area', fn (array $node): bool => ($node['ref'] ?? null) === 'month-swipe');
});

it('falls back to this month for an unreadable month', function () {
    Native::visit('/review/abc')->assertSet('month', '2026-12');
});

it('goes back no further than the month of the first log', function () {
    $fajr = AmalItem::factory()->create();
    DailyLog::factory()->for($fajr, 'item')->create(['date' => '2026-11-10', 'done' => true]);

    Native::visit('/review/2026-11')
        ->assertMissingElement('pressable', reviewRef('month-previous'))
        ->call('previousMonth')
        ->assertSet('month', '2026-11');

    Native::visit('/review/2026-06')->assertSet('month', '2026-11');
});
