<?php

use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Models\WeeklyMuhasabah;
use App\NativeComponents\Week;
use Carbon\CarbonImmutable;
use Native\Mobile\Testing\Native;

beforeEach(function () {
    AmalItem::query()->delete();
    // Tuesday; journal week Sat 2026-12-19 – Fri 2026-12-25.
    $this->travelTo(CarbonImmutable::parse('2026-12-22 10:00', 'Asia/Dhaka'));
    $this->fajr = AmalItem::factory()->create(['name' => 'ফজর']);
});

afterEach(fn () => app()->setLocale('bn'));

it('opens on the current journal week', function () {
    Native::visit('/week')
        ->assertScreen(Week::class)
        ->assertSet('weekStart', '2026-12-19')
        ->assertSee('১৯–২৫ ডিসেম্বর ২০২৬')
        ->assertSee('শনি')
        ->assertSee('শুক্র')
        ->assertDontSee('এই সপ্তাহে ফিরুন');
});

it('shows the weekly score and the best day', function () {
    DailyLog::factory()->for($this->fajr, 'item')->create(['date' => '2026-12-20', 'done' => true]);

    Native::visit('/week')
        ->assertSee('২৫%')
        ->assertSee('১/৪ আমল')
        ->assertSee('সেরা দিন: রবিবার');
});

it('toggles a past day from its cell', function () {
    Native::visit('/week')
        ->tap("cell-{$this->fajr->id}-2026-12-20")
        ->assertSee('১/৪ আমল')
        ->tap("cell-{$this->fajr->id}-2026-12-20")
        ->assertSee('০/৪ আমল');

    expect(DailyLog::where('date', '2026-12-20')->sole()->done)->toBeFalse();
});

it('does not make future cells tappable', function () {
    Native::visit('/week')
        ->assertMissingElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === "cell-{$this->fajr->id}-2026-12-24");
});

it('labels every cell for screen readers', function () {
    Native::visit('/week')
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === "cell-{$this->fajr->id}-2026-12-21"
            && ($node['props']['a11y_label'] ?? null) === 'ফজর, সোমবার: হয়নি')
        ->assertAccessible();
});

it('moves back a week and returns to this week', function () {
    Native::visit('/week')
        ->tap('week-previous')
        ->assertSet('weekStart', '2026-12-12')
        ->assertSee('১২–১৮ ডিসেম্বর ২০২৬')
        ->tap('week-current')
        ->assertSet('weekStart', '2026-12-19');
});

it('never goes past the current week', function () {
    Native::visit('/week')
        ->assertMissingElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'week-next')
        ->call('nextWeek')
        ->assertSet('weekStart', '2026-12-19');
});

it('swipes between weeks', function () {
    Native::visit('/week')
        ->call('onSwipe', 'right')
        ->assertSet('weekStart', '2026-12-12')
        ->call('onSwipe', 'left')
        ->assertSet('weekStart', '2026-12-19');
});

it('opens the muhasabah of the week being viewed', function () {
    Native::visit('/week')
        ->tap('week-previous')
        ->tap('open-muhasabah')
        ->assertNavigatedTo('/week/2026-12-12/muhasabah');
});

it('prompts for muhasabah on friday until it is written', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-25 18:00', 'Asia/Dhaka'));

    Native::visit('/week')->assertSee('আজ শুক্রবার — সপ্তাহের হিসাব নেওয়ার দিন।');

    WeeklyMuhasabah::factory()->create(['week_start' => '2026-12-19']);

    Native::visit('/week')
        ->assertDontSee('আজ শুক্রবার — সপ্তাহের হিসাব নেওয়ার দিন।')
        ->assertSee('এই সপ্তাহের হিসাব লেখা হয়েছে।');
});

it('reads in english', function () {
    app()->setLocale('en');

    Native::visit('/week')
        ->assertSee('19–25 December 2026')
        ->assertSee('Sat')
        ->assertSee('0/4 amal');
});

it('links to the history of past weeks', function () {
    Native::visit('/week')
        ->tap('muhasabah-history')
        ->assertNavigatedTo('/muhasabah');
});

it('ticks softly when a cell is marked done', function () {
    $bridge = Native::fakeBridge()->respondTo('SoftHaptics.Play', ['played' => true]);

    Native::visit('/week')->tap("cell-{$this->fajr->id}-2026-12-20");

    $bridge->assertCalled('SoftHaptics.Play', fn (array $params): bool => $params['style'] === 'tick')
        ->assertNotCalled('Device.Vibrate');
});
