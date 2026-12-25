<?php

use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Models\Setting;
use App\Services\AmalLogger;
use App\Services\ReminderPlanner;
use App\Support\Adhkar;
use Carbon\CarbonImmutable;
use Native\Mobile\Testing\Native;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-18 07:00', 'Asia/Dhaka'));
});

it('has sixteen adhkar in each set with an evening-only and morning-only part', function () {
    $morning = array_column(Adhkar::for(Adhkar::MORNING), 'key');
    $evening = array_column(Adhkar::for(Adhkar::EVENING), 'key');

    expect($morning)->toHaveCount(16)->toContain('adada', 'fitrah')->not->toContain('kalimat', 'baqarah')
        ->and($evening)->toHaveCount(16)->toContain('kalimat', 'baqarah')->not->toContain('adada', 'fitrah');
});

it('has a title, meaning and source for every dhikr in both languages', function (string $locale) {
    app()->setLocale($locale);

    foreach (Adhkar::SETS as $set) {
        foreach (Adhkar::for($set) as $dhikr) {
            foreach (['title', 'meaning', 'source'] as $field) {
                expect(Adhkar::text($dhikr['key'], $field, $set))->not->toBe('')->not->toStartWith('adhkar.');
            }
        }
    }
})->with(['bn', 'en']);

it('uses the evening wording in the evening set', function () {
    $morning = collect(Adhkar::for(Adhkar::MORNING))->firstWhere('key', 'mulk');
    $evening = collect(Adhkar::for(Adhkar::EVENING))->firstWhere('key', 'mulk');

    expect($morning['arabic'])->toStartWith('أَصْبَحْنَا')
        ->and($evening['arabic'])->toStartWith('أَمْسَيْنَا')
        ->and(Adhkar::text('mulk', 'meaning', Adhkar::EVENING))->toContain('সন্ধ্যায়');
});

it('opens the morning set before Asr and the evening set after it', function () {
    Native::visit('/adhkar/now')->wait(0.2)->assertSee(__('adhkar.when.morning'));

    $this->travelTo(CarbonImmutable::parse('2026-12-18 16:30', 'Asia/Dhaka'));
    Native::visit('/adhkar/now')->wait(0.2)->assertSee(__('adhkar.when.evening'));
});

it('lists the set with each count and switches sets', function () {
    Native::visit('/adhkar/morning')->wait(0.2)
        ->assertSee(Adhkar::text('tasbih', 'title', 'morning'))
        ->assertSee('১০০ বার')
        ->call('showSet', 1)
        ->assertSee(Adhkar::text('kalimat', 'title', 'evening'));
});

it('opens a dua in the reader so back returns to the list', function () {
    Native::visit('/adhkar/evening')->wait(0.2)->call('openDhikr', 100 + 4)->assertNavigatedTo('/adhkar/evening/4');
    Native::visit('/adhkar/morning')->wait(0.2)->call('openDhikr', 2)->assertNavigatedTo('/adhkar/morning/2');
});

it('counts taps in the reader and moves on when a dhikr reaches its count', function () {
    $screen = Native::visit('/adhkar/morning/1')->wait(0.2);

    foreach (range(1, 10) as $tap) {
        $screen->tap('adhkar-count-tahlil');
    }

    expect($screen->get('dhikr'))->toBe('2')
        ->and(Setting::get('adhkar.morning'))->toBe(['date' => '2026-12-18', 'counts' => ['tahlil' => 10]]);
});

it('follows a swipe to another dua', function () {
    $screen = Native::visit('/adhkar/evening/0')->wait(0.2)->call('turnTo', 4);

    expect($screen->get('dhikr'))->toBe('4');
});

it('starts a new day with empty counts', function () {
    Setting::put('adhkar.morning', ['date' => '2026-12-17', 'counts' => ['tahlil' => 10]]);

    Native::visit('/adhkar/morning')->wait(0.2)->assertSee('০/১০');
});

it('ticks the morning adhkar amal and goes back when the whole set is done', function () {
    $counts = collect(Adhkar::for('morning'))->mapWithKeys(fn (array $d): array => [$d['key'] => $d['count']])->all();
    $counts['hasbi'] = 6;
    Setting::put('adhkar.morning', ['date' => '2026-12-18', 'counts' => $counts]);

    Native::visit('/adhkar/morning/15')->wait(0.2)->tap('adhkar-count-hasbi')->assertWentBack();

    $item = AmalItem::where('key', 'morning_adhkar')->first();
    expect(DailyLog::where('amal_item_id', $item->id)->whereDate('date', '2026-12-18')->value('done'))->toBeTruthy();
    Native::visit('/adhkar/morning')->wait(0.2)->assertSee(__('adhkar.done_title.morning'));
});

it('opens adhkar from Settings and from the Today row', function () {
    Native::visit('/settings')->wait(0.2)->tap('open-adhkar')->assertNavigatedTo('/adhkar/now');

    $item = AmalItem::where('key', 'evening_adhkar')->first();
    Native::visit('/')->wait(0.2)->call('openAdhkar', 'evening_adhkar')->assertNavigatedTo('/adhkar/evening');
    expect($item)->not->toBeNull();
});

it('sends the adhkar reminders to their set', function () {
    $routes = collect(app(ReminderPlanner::class)->plan(CarbonImmutable::parse('2026-12-18 03:00', 'Asia/Dhaka'), 1))
        ->mapWithKeys(fn ($r): array => [explode('@', $r->id)[0] => $r->route]);

    expect($routes['morning_adhkar'] ?? null)->toBe('/adhkar/morning')
        ->and($routes['evening_adhkar'] ?? null)->toBe('/adhkar/evening');
});

it('hands the counter every colour it draws with', function () {
    $find = function (array $node) use (&$find): ?array {
        if (($node['type'] ?? null) === 'amal_counter') {
            return $node;
        }
        foreach ($node['children'] ?? [] as $child) {
            if ($found = $find($child)) {
                return $found;
            }
        }

        return null;
    };

    $counter = $find(Native::visit('/adhkar/morning/0')->wait(0.2)->tree());
    $props = $counter['props'] ?? [];

    expect($props)->toHaveKeys(['count', 'target', 'label', 'gold', 'deep', 'ink'])
        ->and($props['target'])->toEqual(1.0)
        ->and($props['deep'])->not->toBe('');
});

it('lets the tick play before gliding on, but not after a swipe', function () {
    $find = function (array $node, string $type) use (&$find): ?array {
        if (($node['type'] ?? null) === $type) {
            return $node;
        }
        foreach ($node['children'] ?? [] as $child) {
            if ($found = $find($child, $type)) {
                return $found;
            }
        }

        return null;
    };

    $screen = Native::visit('/adhkar/morning/0')->wait(0.2)->tap('adhkar-count-sayyid_istighfar');
    expect($find($screen->tree(), 'amal_glide_pager')['props'])->toMatchArray(['page' => 1, 'delay' => 380]);

    $screen->call('turnTo', 3);
    expect($find($screen->tree(), 'amal_glide_pager')['props'])->toMatchArray(['page' => 3, 'delay' => 0]);
});

it('unchecks a read-once dua on a second tap and takes back the set tick', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-18 08:00'));
    $counts = collect(Adhkar::for('morning'))->mapWithKeys(fn (array $d): array => [$d['key'] => $d['count']])->all();
    Setting::put('adhkar.morning', ['date' => '2026-12-18', 'counts' => $counts]);
    $item = AmalItem::query()->where('key', 'morning_adhkar')->first();
    app(AmalLogger::class)->complete($item, now());

    $screen = Native::visit('/adhkar/morning/0')->wait(0.2)->tap('adhkar-count-sayyid_istighfar');

    expect($screen->get('dhikr'))->toBe('0')
        ->and(Setting::get('adhkar.morning')['counts'])->not->toHaveKey('sayyid_istighfar')
        ->and(DailyLog::query()->where('amal_item_id', $item->id)->where('done', true)->exists())->toBeFalse();

    $screen->tap('adhkar-count-sayyid_istighfar');
    expect(Setting::get('adhkar.morning')['counts']['sayyid_istighfar'])->toBe(1);
});
