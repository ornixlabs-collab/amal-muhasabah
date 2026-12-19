<?php

use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Services\AmalLogger;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-26 10:00', 'Asia/Dhaka'));
    AmalItem::query()->delete();
    $this->logger = app(AmalLogger::class);
    $this->day = CarbonImmutable::parse('2026-12-19');
});

it('ticks and unticks a check item for one date', function () {
    $item = AmalItem::factory()->create();

    $ticked = $this->logger->toggle($item, $this->day);
    $unticked = $this->logger->toggle($item, $this->day);

    expect($ticked->done)->toBeTrue()
        ->and($unticked->done)->toBeFalse()
        ->and(DailyLog::count())->toBe(1)
        ->and(DailyLog::sole()->date)->toBe('2026-12-19');
});

it('adds to a counter and marks it done at the target', function () {
    $item = AmalItem::factory()->counter(target: 3)->create();

    $this->logger->increment($item, $this->day);
    $this->logger->increment($item, $this->day);
    $log = $this->logger->increment($item, $this->day);

    expect($log->count)->toBe(3)
        ->and($log->done)->toBeTrue();
});

it('keeps counting past the target', function () {
    $item = AmalItem::factory()->counter(target: 1)->create();

    $this->logger->increment($item, $this->day);
    $log = $this->logger->increment($item, $this->day);

    expect($log->count)->toBe(2)->and($log->done)->toBeTrue();
});

it('resets a counter to zero and undone', function () {
    $item = AmalItem::factory()->counter(target: 2)->create();
    $this->logger->increment($item, $this->day, by: 2);

    $log = $this->logger->reset($item, $this->day);

    expect($log->count)->toBe(0)->and($log->done)->toBeFalse();
});

it('toggling a counter fills it to the target, and toggling again clears it', function () {
    $item = AmalItem::factory()->counter(target: 100)->create();

    $filled = $this->logger->toggle($item, $this->day);
    $cleared = $this->logger->toggle($item, $this->day);

    expect($filled->count)->toBe(100)->and($filled->done)->toBeTrue()
        ->and($cleared->count)->toBe(0)->and($cleared->done)->toBeFalse();
});

it('toggles the optional tag such as jamaat without touching done', function () {
    $item = AmalItem::factory()->create(['tag' => 'জামাতে']);
    $this->logger->toggle($item, $this->day);

    $log = $this->logger->toggleTag($item, $this->day);

    expect($log->tagged)->toBeTrue()->and($log->done)->toBeTrue();
});

it('unticks a weekly item on the day it was actually done', function () {
    $item = AmalItem::factory()->weekly()->create();
    $this->logger->toggle($item, CarbonImmutable::parse('2026-12-21'));

    $this->logger->toggle($item, CarbonImmutable::parse('2026-12-24'));

    expect(DailyLog::where('done', true)->count())->toBe(0);
});

it('refuses to log a future date', function () {
    $item = AmalItem::factory()->create();

    $this->logger->toggle($item, CarbonImmutable::now()->addDay());
})->throws(InvalidArgumentException::class);

it('clears every done log of the week when unticking a weekly item', function () {
    $item = AmalItem::factory()->weekly()->create();
    DailyLog::factory()->for($item, 'item')->create(['date' => '2026-12-20', 'done' => true]);
    DailyLog::factory()->for($item, 'item')->create(['date' => '2026-12-22', 'done' => true]);

    $this->logger->toggle($item, CarbonImmutable::parse('2026-12-24'));

    expect(DailyLog::where('done', true)->count())->toBe(0);
});

it('accumulates a weekly counter across days of the same week', function () {
    $item = AmalItem::factory()->weekly()->counter(target: 2)->create();

    $this->logger->increment($item, CarbonImmutable::parse('2026-12-19'));
    $log = $this->logger->increment($item, CarbonImmutable::parse('2026-12-20'));

    expect($log->count)->toBe(2)
        ->and($log->done)->toBeTrue()
        ->and(DailyLog::count())->toBe(1);
});

it('resets a weekly counter for the whole week', function () {
    $item = AmalItem::factory()->weekly()->counter(target: 2)->create();
    $this->logger->increment($item, CarbonImmutable::parse('2026-12-19'), by: 2);

    $this->logger->reset($item, CarbonImmutable::parse('2026-12-21'));

    expect(DailyLog::sum('count'))->toBe(0);
});
