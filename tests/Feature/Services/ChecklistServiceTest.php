<?php

use App\Enums\AmalCategory;
use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Services\ChecklistService;
use Carbon\CarbonImmutable;

beforeEach(function () {
    AmalItem::query()->delete();
    $this->checklist = app(ChecklistService::class);
});

it('groups due items by category in journal order and skips empty categories', function () {
    AmalItem::factory()->create(['name' => 'তিলাওয়াত', 'category' => AmalCategory::Quran]);
    AmalItem::factory()->create(['name' => 'ফজর', 'category' => AmalCategory::FardSalah]);

    $groups = $this->checklist->forDate(CarbonImmutable::parse('2026-12-19'));

    expect(array_map(fn ($group) => $group->category, $groups))->toBe([AmalCategory::FardSalah, AmalCategory::Quran])
        ->and($groups[0]->entries[0]->item->name)->toBe('ফজর');
});

it('leaves out items not scheduled on that weekday and paused items', function () {
    AmalItem::factory()->onDays([1, 4])->create(['name' => 'রোজা']);
    AmalItem::factory()->inactive()->create(['name' => 'বন্ধ']);
    AmalItem::factory()->create(['name' => 'প্রতিদিন']);

    $tuesday = $this->checklist->forDate(CarbonImmutable::parse('2026-12-22'));
    $monday = $this->checklist->forDate(CarbonImmutable::parse('2026-12-21'));

    expect(collect($tuesday)->flatMap->entries->map->item->pluck('name')->all())->toBe(['প্রতিদিন'])
        ->and(collect($monday)->flatMap->entries->map->item->pluck('name')->all())->toContain('রোজা');
});

it('reads the log of that exact date only', function () {
    $item = AmalItem::factory()->create();
    DailyLog::factory()->for($item, 'item')->create(['date' => '2026-12-18', 'done' => true]);

    $entryOnLoggedDay = $this->checklist->forDate(CarbonImmutable::parse('2026-12-18'))[0]->entries[0];
    $entryNextDay = $this->checklist->forDate(CarbonImmutable::parse('2026-12-19'))[0]->entries[0];

    expect($entryOnLoggedDay->isDone)->toBeTrue()
        ->and($entryNextDay->isDone)->toBeFalse();
});

it('counts a weekly item as done for the whole saturday to friday week', function () {
    $item = AmalItem::factory()->weekly()->create();
    DailyLog::factory()->for($item, 'item')->create(['date' => '2026-12-23', 'done' => true]); // Wednesday

    $saturday = $this->checklist->forDate(CarbonImmutable::parse('2026-12-19'))[0]->entries[0];
    $friday = $this->checklist->forDate(CarbonImmutable::parse('2026-12-25'))[0]->entries[0];
    $nextSaturday = $this->checklist->forDate(CarbonImmutable::parse('2026-12-26'))[0]->entries[0];

    expect($saturday->isDone)->toBeTrue()
        ->and($saturday->doneOnAnotherDay)->toBeTrue()
        ->and($friday->isDone)->toBeTrue()
        ->and($nextSaturday->isDone)->toBeFalse();
});
