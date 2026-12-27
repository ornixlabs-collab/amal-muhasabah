<?php

use App\Enums\AmalCategory;
use App\Models\AmalItem;
use App\Models\DailyLog;
use App\NativeComponents\Today;
use Carbon\CarbonImmutable;
use Native\Mobile\Testing\Native;

beforeEach(function () {
    // Saturday 19 December 2026, mid-morning in Dhaka.
    $this->travelTo(CarbonImmutable::parse('2026-12-19 10:00', 'Asia/Dhaka'));
});

/**
 * Replace the seeded list with a small, known one.
 *
 * @return array{check: AmalItem, counter: AmalItem}
 */
function smallList(): array
{
    AmalItem::query()->delete();

    return [
        'check' => AmalItem::factory()->create(['name' => 'ফজর', 'category' => AmalCategory::FardSalah, 'tag' => 'জামাতে']),
        'counter' => AmalItem::factory()->counter(target: 3)->create(['name' => 'ইস্তিগফার', 'category' => AmalCategory::Dhikr]),
    ];
}

it('lists the seeded amal grouped under bengali category headings', function () {
    Native::visit('/')
        ->assertSee('ফরজ নামাজ')
        ->assertSee('সুন্নাহ ও নফল নামাজ')
        ->assertSee('আত্মশুদ্ধি')
        ->assertSee('ফজর')
        ->assertSee('ইস্তিগফার');
});

it('ticks a check amal when its row is tapped', function () {
    ['check' => $fajr] = smallList();

    Native::visit('/')->tap("amal-{$fajr->id}");

    expect(DailyLog::where('amal_item_id', $fajr->id)->sole())
        ->date->toBe('2026-12-19')
        ->done->toBeTrue();
});

it('adds one to a counter with its plus button', function () {
    ['counter' => $istighfar] = smallList();

    Native::visit('/')
        ->tap("amal-{$istighfar->id}-plus")
        ->tap("amal-{$istighfar->id}-plus")
        ->assertSee('২/৩');

    expect(DailyLog::where('amal_item_id', $istighfar->id)->sole()->count)->toBe(2);
});

it('toggles the jamaat tag on a prayer', function () {
    ['check' => $fajr] = smallList();

    Native::visit('/')->tap("amal-{$fajr->id}-tag");

    expect(DailyLog::where('amal_item_id', $fajr->id)->sole()->tagged)->toBeTrue();
});

it('shows progress in bengali digits and updates it after a tick', function () {
    ['check' => $fajr] = smallList();

    Native::visit('/')
        ->assertSee('০%')
        ->assertSee('০/২')
        ->tap("amal-{$fajr->id}")
        ->assertSee('৫০%')
        ->assertSee('১/২');
});

it('fills the bar of a category by the share of it that is done', function () {
    ['check' => $fajr] = smallList();

    // One bar per category: "weight:value:colour:track".
    $values = fn ($screen): array => array_map(
        fn (string $part): float => (float) explode(':', $part)[1],
        explode(';', findNode($screen->tree(), 'progress-bars')['props']['parts']),
    );

    $screen = Native::visit('/');
    expect($values($screen))->toBe([0.0, 0.0]);

    $screen->tap("amal-{$fajr->id}");
    expect($values($screen))->toBe([1.0, 0.0]);
});

it('celebrates with a vibration and alhamdulillah when the last amal is done', function () {
    ['check' => $fajr, 'counter' => $istighfar] = smallList();
    $bridge = Native::fakeBridge()->respondTo('SoftHaptics.Play', ['played' => true]);

    Native::visit('/')
        ->tap("amal-{$istighfar->id}")
        ->assertSet('celebrating', false)
        ->tap("amal-{$fajr->id}")
        ->assertSet('celebrating', true)
        ->assertSee('আলহামদুলিল্লাহ')
        ->tap('celebration-close')
        ->assertSet('celebrating', false);

    $bridge->assertCalled('SoftHaptics.Play', fn (array $params): bool => $params['style'] === 'tick')
        ->assertCalled('SoftHaptics.Play', fn (array $params): bool => $params['style'] === 'celebrate')
        ->assertNotCalled('Device.Vibrate');
});

it('does not celebrate again when the day was already complete', function () {
    // Once per day: re-ticking after closing must not bring the overlay back.
    ['check' => $fajr, 'counter' => $istighfar] = smallList();

    Native::visit('/')
        ->tap("amal-{$istighfar->id}")
        ->tap("amal-{$fajr->id}")
        ->tap('celebration-close')
        ->tap("amal-{$fajr->id}")
        ->tap("amal-{$fajr->id}")
        ->assertSet('celebrating', false);
});

it('moves to the previous day by button and by swiping right', function () {
    Native::visit('/')
        ->tap('day-previous')
        ->assertSet('date', '2026-12-18')
        ->assertSee('আজকে ফিরুন')
        ->call('onSwipe', 'right')
        ->assertSet('date', '2026-12-17')
        ->call('onSwipe', 'left')
        ->assertSet('date', '2026-12-18')
        ->tap('day-today')
        ->assertSet('date', '2026-12-19');
});

it('gives the day swipe the shown day and the days either side', function () {
    $swipeOf = function ($screen): array {
        $find = function (array $node) use (&$find): ?array {
            if (($node['type'] ?? null) === 'amal_day_swipe') {
                return $node['props'] ?? [];
            }
            foreach ($node['children'] ?? [] as $child) {
                if (($found = $find($child)) !== null) {
                    return $found;
                }
            }

            return null;
        };

        return $find($screen->tree()) ?? [];
    };

    $today = Native::visit('/');
    $props = $swipeOf($today);

    expect($props)->toMatchArray(['day' => '2026-12-19', 'newer' => false, 'next' => ''])
        ->and($props['prev'])->toContain('১৮ ডিসেম্বর')
        ->and($props['on_swipe'] ?? 0)->toBeGreaterThan(0);

    $props = $swipeOf($today->call('onSwipe', 'right'));

    expect($props)->toMatchArray(['day' => '2026-12-18', 'newer' => true])
        ->and($props['next'])->toContain('১৯ ডিসেম্বর')
        ->and($props['prev'])->toContain('১৭ ডিসেম্বর');
});

it('never moves past today', function () {
    Native::visit('/')
        ->call('nextDay')
        ->assertSet('date', '2026-12-19')
        ->call('onSwipe', 'left')
        ->assertSet('date', '2026-12-19');
});

it('logs a past day against that day, not today', function () {
    ['check' => $fajr] = smallList();

    Native::visit('/')
        ->tap('day-previous')
        ->tap("amal-{$fajr->id}");

    expect(DailyLog::where('amal_item_id', $fajr->id)->sole()->date)->toBe('2026-12-18');
});

it('counts with the quick tasbih card', function () {
    ['counter' => $istighfar] = smallList();

    Native::visit('/')
        ->assertSet('tasbihItemId', $istighfar->id)
        ->tap('tasbih-tap')
        ->tap('tasbih-tap')
        ->tap('tasbih-tap');

    expect(DailyLog::where('amal_item_id', $istighfar->id)->sole())
        ->count->toBe(3)
        ->done->toBeTrue();
});

it('shows only amal scheduled for that weekday', function () {
    AmalItem::query()->delete();
    AmalItem::factory()->onDays([1, 4])->create(['name' => 'নফল রোজা']);
    AmalItem::factory()->create(['name' => 'ফজর']);

    Native::visit('/')->assertDontSee('নফল রোজা'); // Saturday
});

it('opens the amal list editor', function () {
    Native::visit('/')
        ->tap('edit-amal-list')
        ->assertNavigatedTo('/amal');
});

it('keeps the today screen accessible', function () {
    smallList();

    Native::test(Today::class)->assertAccessible();
});

it('picks a new tasbih counter on resume when the chosen one was removed in the editor', function () {
    ['counter' => $istighfar] = smallList();
    $durood = AmalItem::factory()->counter(target: 100)->create(['name' => 'দরূদ', 'category' => AmalCategory::Dhikr]);

    $screen = Native::visit('/')->assertSet('tasbihItemId', $istighfar->id);

    $istighfar->delete();

    $screen->call('onResume')
        ->assertSet('tasbihItemId', $durood->id)
        ->assertSee('দরূদ');
});

it('only celebrates a completed today, once per day', function () {
    ['check' => $fajr, 'counter' => $istighfar] = smallList();

    Native::visit('/')
        ->tap('day-previous')
        ->tap("amal-{$istighfar->id}")
        ->tap("amal-{$fajr->id}")
        ->assertSet('celebrating', false)
        ->tap('day-today')
        ->tap("amal-{$istighfar->id}")
        ->tap("amal-{$fajr->id}")
        ->assertSet('celebrating', true)
        ->tap('celebration-close')
        ->tap("amal-{$fajr->id}")
        ->tap("amal-{$fajr->id}")
        ->assertSet('celebrating', false);
});

it('drops a leftover celebration when the screen resumes', function () {
    ['check' => $fajr, 'counter' => $istighfar] = smallList();

    Native::visit('/')
        ->tap("amal-{$istighfar->id}")
        ->tap("amal-{$fajr->id}")
        ->assertSet('celebrating', true)
        ->call('onResume')
        ->assertSet('celebrating', false);
});

it('announces done state and counts to screen readers', function () {
    ['check' => $fajr, 'counter' => $istighfar] = smallList();

    Native::visit('/')
        ->tap("amal-{$fajr->id}")
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === "amal-{$fajr->id}"
            && ($node['props']['a11y_label'] ?? null) === 'ফজর, সম্পন্ন')
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === "amal-{$istighfar->id}"
            && ($node['props']['a11y_label'] ?? null) === 'ইস্তিগফার, ০/৩ বার, অসম্পন্ন');
});

it('hides the next-day arrow on today instead of only dimming it', function () {
    Native::visit('/')
        ->assertMissingElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'day-next')
        ->tap('day-previous')
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'day-next');
});

it('says alhamdulillah out loud once when today becomes complete', function () {
    ['check' => $fajr, 'counter' => $istighfar] = smallList();
    $bridge = Native::fakeBridge()->respondTo('MediaPlayer.Play', ['success' => true]);

    Native::visit('/')
        ->tap("amal-{$istighfar->id}")
        ->tap("amal-{$fajr->id}")
        ->tap('celebration-close')
        ->tap("amal-{$fajr->id}")
        ->tap("amal-{$fajr->id}");

    $bridge->assertCalledTimes('MediaPlayer.Play', 1)
        ->assertCalled('MediaPlayer.Play', fn (array $params): bool => $params['source'] === public_path('audio/alhamdulillah.m4a')
            && $params['loop'] === false);
});

it('stays silent when the celebration sound is turned off', function () {
    config(['amal.celebration.sound' => false]);
    ['check' => $fajr, 'counter' => $istighfar] = smallList();
    $bridge = Native::fakeBridge();

    Native::visit('/')
        ->tap("amal-{$istighfar->id}")
        ->tap("amal-{$fajr->id}")
        ->assertSet('celebrating', true);

    $bridge->assertNotCalled('MediaPlayer.Play');
});

it('taps softly on every tasbih count, like a bead', function () {
    ['counter' => $istighfar] = smallList();
    $bridge = Native::fakeBridge()->respondTo('SoftHaptics.Play', ['played' => true]);

    Native::visit('/')->tap('tasbih-tap')->tap('tasbih-tap');

    $bridge->assertCalledTimes('SoftHaptics.Play', 2);
});

it('copies the day as formatted text and confirms it', function () {
    ['check' => $fajr, 'counter' => $istighfar] = smallList();
    $bridge = Native::fakeBridge();

    Native::visit('/')
        ->tap("amal-{$fajr->id}")
        ->tap("amal-{$fajr->id}-tag")
        ->tap("amal-{$istighfar->id}-plus")
        ->tap('copy-day')
        ->assertSee('কপি হয়েছে');

    $bridge->assertCalled('AmalDevice.CopyText', function (array $params): bool {
        $lines = explode("\n", $params['text']);

        return $lines[0] === '*আমল মুহাসাবাহ*'
            && $lines[1] === 'শনিবার, ১৯ ডিসেম্বর ২০২৬'
            && in_array('*আজ ১/২ আমল হয়েছে (৫০%)*', $lines, true)
            && in_array('▰▰▰▰▰▱▱▱▱▱', $lines, true)
            && in_array('*✅ যা করেছি*', $lines, true)
            && in_array('• ফজর (জামাতে)', $lines, true)
            && in_array('*⏳ বাকি আছে*', $lines, true)
            && in_array('• ইস্তিগফার, ১/৩ বার', $lines, true)
            && array_search('• ফজর (জামাতে)', $lines, true) < array_search('*⏳ বাকি আছে*', $lines, true);
    });
});

it('copies a past day with that day\'s date', function () {
    smallList();
    $bridge = Native::fakeBridge();

    Native::visit('/')->tap('day-previous')->tap('copy-day');

    $bridge->assertCalled('AmalDevice.CopyText', fn (array $params): bool => str_contains($params['text'], 'শুক্রবার, ১৮ ডিসেম্বর ২০২৬')
        && str_contains($params['text'], '*সেদিন ০/২ আমল হয়েছে (০%)*')
        && ! str_contains($params['text'], 'যা করেছি'));
});

it('shows the copied ribbon below the status bar', function () {
    smallList();
    Native::fakeBridge();

    $ribbon = findNode(Native::visit('/')->tap('copy-day')->tree(), 'save-ribbon');
    $row = (function (array $node) use (&$row): ?array {
        foreach ($node['children'] ?? [] as $child) {
            if (($child['children'][0]['ref'] ?? null) === 'save-ribbon') {
                return $child;
            }
            if ($found = $row($child)) {
                return $found;
            }
        }

        return null;
    });

    expect($ribbon)->not->toBeNull()
        ->and($row(Native::visit('/')->tap('copy-day')->tree())['layout']['safe_area'] ?? null)->toBe(2);
});

it('keeps an absolute child on today before and after the ribbon, so the page is not rebuilt', function () {
    smallList();
    Native::fakeBridge();
    $screen = Native::visit('/');

    expect(findNode($screen->tree(), 'save-ribbon-anchor'))->not->toBeNull();

    $screen->tap('copy-day');

    expect(findNode($screen->tree(), 'save-ribbon-anchor'))->toBeNull()
        ->and(findNode($screen->tree(), 'save-ribbon'))->not->toBeNull();
});
