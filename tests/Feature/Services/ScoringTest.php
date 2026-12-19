<?php

use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Services\Scoring;
use Carbon\CarbonImmutable;

beforeEach(fn () => AmalItem::query()->delete());

it('scores a day as done items over due items', function () {
    $items = AmalItem::factory()->count(4)->create();
    DailyLog::factory()->for($items[0], 'item')->create(['date' => '2026-12-19', 'done' => true]);
    DailyLog::factory()->for($items[1], 'item')->create(['date' => '2026-12-19', 'done' => false]);

    $progress = app(Scoring::class)->forDate(CarbonImmutable::parse('2026-12-19'));

    expect($progress->done)->toBe(1)
        ->and($progress->total)->toBe(4)
        ->and($progress->ratio())->toBe(0.25)
        ->and($progress->isComplete())->toBeFalse();
});

it('counts a counter only once it reaches its target', function () {
    $counter = AmalItem::factory()->counter(target: 100)->create();
    DailyLog::factory()->for($counter, 'item')->create(['date' => '2026-12-19', 'count' => 60]);

    expect(app(Scoring::class)->forDate(CarbonImmutable::parse('2026-12-19'))->done)->toBe(0);
});

it('is complete when every due item is done', function () {
    $item = AmalItem::factory()->create();
    DailyLog::factory()->for($item, 'item')->create(['date' => '2026-12-19', 'done' => true]);

    expect(app(Scoring::class)->forDate(CarbonImmutable::parse('2026-12-19'))->isComplete())->toBeTrue();
});

it('never calls an empty day complete or divides by zero', function () {
    $progress = app(Scoring::class)->forDate(CarbonImmutable::parse('2026-12-19'));

    expect($progress->total)->toBe(0)
        ->and($progress->ratio())->toBe(0.0)
        ->and($progress->isComplete())->toBeFalse();
});
