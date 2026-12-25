<?php

use App\Enums\AmalCategory;
use App\Enums\AmalKind;
use App\Enums\AmalSchedule;
use App\Models\AmalItem;
use Carbon\CarbonInterface;
use Database\Seeders\DefaultAmalSeeder;

it('seeds the journal default list through the migration', function () {
    expect(AmalItem::count())->toBe(30);

    $countsPerCategory = AmalItem::all()->countBy(fn (AmalItem $item): string => $item->category->value)->all();

    expect($countsPerCategory)->toBe([
        AmalCategory::FardSalah->value => 5,
        AmalCategory::Jumuah->value => 5,
        AmalCategory::SunnahSalah->value => 4,
        AmalCategory::Quran->value => 3,
        AmalCategory::Dhikr->value => 6,
        AmalCategory::IlmHuquq->value => 3,
        AmalCategory::Tazkiyah->value => 4,
    ]);
});

it('seeds counters, tags and day schedules from the journal', function () {
    $istighfar = AmalItem::where('key', 'istighfar')->sole();
    $fast = AmalItem::where('key', 'nafl_fast')->sole();

    expect($istighfar->kind)->toBe(AmalKind::Counter)
        ->and($istighfar->target_count)->toBe(100)
        ->and($istighfar->unit)->toBe('বার')
        ->and(AmalItem::where('key', 'fajr')->sole()->tag)->toBe('জামাতে')
        ->and($fast->schedule)->toBe(AmalSchedule::Days)
        ->and($fast->schedule_days)->toBe([CarbonInterface::MONDAY, CarbonInterface::THURSDAY])
        ->and(AmalItem::where('key', 'jumuah_kahf')->sole()->schedule_days)->toBe([CarbonInterface::FRIDAY]);
});

it('does not duplicate or overwrite items when seeding again on update', function () {
    AmalItem::where('key', 'fajr')->update(['name' => 'ফজর (নিজের নাম)']);
    AmalItem::where('key', 'witr')->delete();

    (new DefaultAmalSeeder)->run();

    expect(AmalItem::count())->toBe(30)
        ->and(AmalItem::where('key', 'fajr')->sole()->name)->toBe('ফজর (নিজের নাম)');
});
