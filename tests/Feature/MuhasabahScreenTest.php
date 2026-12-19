<?php

use App\Models\AmalItem;
use App\Models\WeeklyMuhasabah;
use App\NativeComponents\Muhasabah;
use App\NativeComponents\MuhasabahHistory;
use Carbon\CarbonImmutable;
use Native\Mobile\Edge\NativeComponent;
use App\Support\SaveFeedback;
use Native\Mobile\Testing\Native;

beforeEach(function () {
    AmalItem::query()->delete();
    $this->travelTo(CarbonImmutable::parse('2026-12-25 20:00', 'Asia/Dhaka'));
    AmalItem::factory()->create(['name' => 'ফজর']);
});

afterEach(fn () => app()->setLocale('bn'));

it('opens the week from the route with its score summary', function () {
    Native::visit('/week/2026-12-19/muhasabah')
        ->assertScreen(Muhasabah::class)
        ->assertNavTitle('সাপ্তাহিক মুহাসাবাহ')
        ->assertTabBarHidden()
        ->assertSee('১৯–২৫ ডিসেম্বর ২০২৬')
        ->assertSee('০%')
        ->assertSee('আলহামদুলিল্লাহ — যা ভালো হয়েছে')
        ->assertSee('আগামী সপ্তাহের ৩টি সংকল্প');
});

it('rates the heart and saves the reflection', function () {
    Native::visit('/week/2026-12-19/muhasabah')
        ->tap('heart-4')
        ->assertSet('heartRating', 4)
        ->set('wentWell', 'ফজর জামাতে')
        ->set('resolution1', 'সকালের আযকার')
        ->set('learned', 'সবর')
        ->tap('muhasabah-save')
        ->assertDontSee('সংরক্ষিত হয়েছে, আলহামদুলিল্লাহ');

    expect(WeeklyMuhasabah::sole())
        ->heart_rating->toBe(4)
        ->went_well->toBe('ফজর জামাতে')
        ->resolutions->toBe(['সকালের আযকার', '', ''])
        ->learned->toBe('সবর');
});

it('tapping the chosen heart again clears it', function () {
    Native::visit('/week/2026-12-19/muhasabah')
        ->tap('heart-3')
        ->tap('heart-3')
        ->assertSet('heartRating', null);
});

it('loads what was saved before', function () {
    WeeklyMuhasabah::factory()->create(['week_start' => '2026-12-12', 'learned' => 'শোকর', 'heart_rating' => 2]);

    Native::visit('/week/2026-12-12/muhasabah')
        ->assertSet('learned', 'শোকর')
        ->assertSet('heartRating', 2);
});

it('normalises any date in the week to its start', function () {
    Native::visit('/week/2026-12-23/muhasabah')->assertSet('week', '2026-12-19');
});

it('does not offer a form for a week that has not started', function () {
    Native::visit('/week/2026-12-26/muhasabah')
        ->assertSee('এই সপ্তাহ এখনো শুরু হয়নি।')
        ->assertMissingElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'muhasabah-save');
});

it('keeps the form accessible', function () {
    Native::visit('/week/2026-12-19/muhasabah')
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'heart-2'
            && ($node['props']['a11y_label'] ?? null) === '৫ এর মধ্যে ২')
        ->assertAccessible();
});

it('lists past weeks newest first and opens one', function () {
    WeeklyMuhasabah::factory()->create(['week_start' => '2026-12-05', 'score_done' => 10, 'score_due' => 40]);
    WeeklyMuhasabah::factory()->create(['week_start' => '2026-12-12', 'score_done' => 30, 'score_due' => 40]);

    Native::visit('/muhasabah')
        ->assertScreen(MuhasabahHistory::class)
        ->assertNavTitle('মুহাসাবাহর খাতা')
        ->assertSee('১২–১৮ ডিসেম্বর ২০২৬')
        ->assertSee('৭৫%')
        ->assertSee('২৫%')
        ->tap('history-2026-12-12')
        ->assertNavigatedTo('/week/2026-12-12/muhasabah');
});

it('says so when there is no history yet', function () {
    Native::visit('/muhasabah')->assertSee('এখনো কোনো সপ্তাহের মুহাসাবাহ লেখা হয়নি।');
});

it('reads in english', function () {
    app()->setLocale('en');

    Native::visit('/week/2026-12-19/muhasabah')
        ->assertNavTitle('Weekly muhasabah')
        ->assertSee('Alhamdulillah — what went well')
        ->assertSee('19–25 December 2026');
});

it('shows saved resolutions in their fields when reopened', function () {
    WeeklyMuhasabah::factory()->create(['week_start' => '2026-12-19', 'resolutions' => ['AAA', 'BBB', 'CCC']]);

    $screen = Native::visit('/week/2026-12-19/muhasabah');

    foreach (['AAA', 'BBB', 'CCC'] as $text) {
        $screen->assertElement('outlined_text_input', fn (array $node): bool => ($node['props']['value'] ?? null) === $text);
    }
});

it('shows a validation message on the field it belongs to', function () {
    Native::visit('/week/2026-12-19/muhasabah')
        ->set('learned', str_repeat('ক', 2001))
        ->tap('muhasabah-save')
        ->assertSee('লেখাটি অনেক বড়, একটু সংক্ষেপ করুন');

    expect(WeeklyMuhasabah::count())->toBe(0);
});

it('builds the week score once, not on every keystroke', function () {
    $screen = Native::visit('/week/2026-12-19/muhasabah');
    DB::enableQueryLog();

    $screen->set('wentWell', 'ক')->set('wentWell', 'কখ');

    expect(count(DB::getQueryLog()))->toBe(0);
});

function ribbon(): Closure
{
    return fn (array $node): bool => ($node['ref'] ?? null) === 'save-ribbon';
}

it('confirms a save in the app, with a gentle haptic and no system toast', function () {
    $bridge = Native::fakeBridge()->respondTo('SoftHaptics.Play', ['played' => true]);

    Native::visit('/week/2026-12-19/muhasabah')
        ->tap('muhasabah-save')
        ->wait(0.2)
        ->assertElement('column', fn (array $node): bool => ($node['ref'] ?? null) === 'save-ribbon')
        ->assertSee('মুহাসাবাহ সংরক্ষিত হয়েছে')
        ->assertSee('সংরক্ষিত — আলহামদুলিল্লাহ');

    $bridge->assertCalled('SoftHaptics.Play', fn (array $params): bool => $params['style'] === 'success')
        ->assertNotCalled('Dialog.Toast')
        ->assertNotCalled('Device.Vibrate');
});

it('fades the confirmation out and puts the button back', function () {
    $screen = Native::visit('/week/2026-12-19/muhasabah')->tap('muhasabah-save');

    $screen->wait(3.0)
        ->assertElement('column', fn (array $node): bool => ($node['ref'] ?? null) === 'save-ribbon'
            && ($node['props']['opacity'] ?? null) == 0)
        ->assertSee('সংরক্ষণ করুন');

    $screen->wait(0.5)
        ->assertMissingElement('column', ribbon())
        ->assertDontSee('মুহাসাবাহ সংরক্ষিত হয়েছে');
});

it('shows nothing before saving', function () {
    Native::visit('/week/2026-12-19/muhasabah')
        ->assertMissingElement('column', ribbon())
        ->assertSee('সংরক্ষণ করুন');
});

it('gives a light tap when a heart is chosen', function () {
    $bridge = Native::fakeBridge()->respondTo('SoftHaptics.Play', ['played' => true]);

    Native::visit('/week/2026-12-19/muhasabah')->tap('heart-3');

    $bridge->assertCalled('SoftHaptics.Play', fn (array $params): bool => $params['style'] === 'select');
});

it('redraws every 250ms only while the confirmation is on screen', function () {
    $polls = fn ($screen): array => array_keys(Closure::bind(fn () => $this->bladePollDeadlines, $screen->instance(), NativeComponent::class)());

    // Let the content settle first: its entrance asks for one redraw of its own.
    $screen = Native::visit('/week/2026-12-19/muhasabah')->wait(0.2);
    expect($polls($screen))->toBe([]);

    $screen->tap('muhasabah-save');
    expect($polls($screen))->toBe([250]);

    $screen->wait(3.5);
    expect($polls($screen))->toBe([]);
});

it('drains the gold progress bar in one smooth native slide', function () {
    $bar = fn (array $node): bool => ($node['ref'] ?? null) === 'save-ribbon-bar';
    $track = fn (array $node): bool => ($node['ref'] ?? null) === 'save-ribbon-track';

    $screen = Native::visit('/week/2026-12-19/muhasabah')->tap('muhasabah-save');

    $screen->assertElement('pressable', $track)
        ->assertElement('rect', fn (array $node): bool => $bar($node) && (float) ($node['props']['translate-x'] ?? 0) === 0.0)
        ->wait(0.3)
        ->assertElement('rect', fn (array $node): bool => $bar($node)
            && (float) $node['props']['translate-x'] === (float) -SaveFeedback::BAR_TRAVEL_DP
            && $node['props']['animate-duration'] == 2680
            && $node['props']['animate-easing'] === 'linear');
});

it('keeps the bar drained while the ribbon leaves', function () {
    $bar = fn (array $node): bool => ($node['ref'] ?? null) === 'save-ribbon-bar';

    Native::visit('/week/2026-12-19/muhasabah')
        ->tap('muhasabah-save')
        ->wait(2.9)
        ->assertElement('rect', fn (array $node): bool => $bar($node)
            && (float) $node['props']['translate-x'] === (float) -SaveFeedback::BAR_TRAVEL_DP);
});

it('closes the confirmation early from its close button', function () {
    $screen = Native::visit('/week/2026-12-19/muhasabah')
        ->tap('muhasabah-save')
        ->wait(0.3)
        ->tap('save-ribbon-close')
        ->assertSee('সংরক্ষণ করুন')
        ->assertElement('column', fn (array $node): bool => ($node['ref'] ?? null) === 'save-ribbon' && ($node['props']['opacity'] ?? $node['style']['opacity'] ?? null) == 0);

    $screen->wait(0.6)->assertMissingElement('column', ribbon());
});
