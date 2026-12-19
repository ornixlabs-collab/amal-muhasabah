<?php

use App\Enums\AmalCategory;
use App\Models\AmalItem;
use App\Models\DailyLog;
use Carbon\CarbonImmutable;

it('is scheduled every day when daily or weekly', function () {
    $daily = AmalItem::factory()->make();
    $weekly = AmalItem::factory()->weekly()->make();

    foreach (range(0, 6) as $offset) {
        $date = CarbonImmutable::parse('2026-12-19')->addDays($offset);

        expect($daily->isScheduledOn($date))->toBeTrue()
            ->and($weekly->isScheduledOn($date))->toBeTrue();
    }
});

it('is scheduled only on its listed weekdays', function () {
    $mondayThursday = AmalItem::factory()->onDays([1, 4])->make();

    expect($mondayThursday->isScheduledOn(CarbonImmutable::parse('2026-12-21')))->toBeTrue()  // Monday
        ->and($mondayThursday->isScheduledOn(CarbonImmutable::parse('2026-12-24')))->toBeTrue() // Thursday
        ->and($mondayThursday->isScheduledOn(CarbonImmutable::parse('2026-12-22')))->toBeFalse(); // Tuesday
});

it('treats a check as done only when its log is ticked', function () {
    $item = AmalItem::factory()->make();

    expect($item->isDoneBy(null))->toBeFalse()
        ->and($item->isDoneBy(new DailyLog(['done' => false])))->toBeFalse()
        ->and($item->isDoneBy(new DailyLog(['done' => true])))->toBeTrue();
});

it('treats a counter as done once the count reaches the target', function () {
    $item = AmalItem::factory()->counter(target: 100)->make();

    expect($item->isDoneBy(new DailyLog(['count' => 99])))->toBeFalse()
        ->and($item->isDoneBy(new DailyLog(['count' => 100])))->toBeTrue()
        ->and($item->isDoneBy(new DailyLog(['count' => 140])))->toBeTrue();
});

it('lists active items in journal order: category first, then position', function () {
    AmalItem::query()->delete();
    AmalItem::factory()->create(['name' => 'C', 'category' => AmalCategory::Quran, 'sort_order' => 0]);
    AmalItem::factory()->create(['name' => 'B', 'category' => AmalCategory::FardSalah, 'sort_order' => 1]);
    AmalItem::factory()->create(['name' => 'A', 'category' => AmalCategory::FardSalah, 'sort_order' => 0]);
    AmalItem::factory()->inactive()->create(['name' => 'off', 'category' => AmalCategory::FardSalah]);

    expect(AmalItem::activeInJournalOrder()->pluck('name')->all())->toBe(['A', 'B', 'C']);
});
