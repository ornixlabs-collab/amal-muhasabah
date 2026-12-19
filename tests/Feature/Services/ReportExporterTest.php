<?php

use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Services\ReportExporter;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-18 12:00', 'Asia/Dhaka'));
});

it('describes the week with a cell for each day of each amal', function () {
    $fajr = AmalItem::query()->where('key', 'fajr')->first();
    DailyLog::query()->create(['amal_item_id' => $fajr->id, 'date' => '2026-12-17', 'done' => true]);

    $page = app(ReportExporter::class)->week(CarbonImmutable::parse('2026-12-18'));
    $block = $page['blocks'][0];
    $row = collect($block['rows'])->firstWhere('label', $fajr->name);

    expect($page['heading'])->toStartWith('সাপ্তাহিক হিসাব:')
        ->and($page['summary'])->toStartWith('অর্জন: ১/')
        ->and($page['percent'])->toEndWith('%')
        ->and($page['footer'])->toStartWith('আমল মুহাসাবাহ · ')
        ->and($block['heading'])->toBe($fajr->category->label())
        ->and($block['columns'])->toHaveCount(7)
        ->and($row['cells'])->toHaveCount(7)
        ->and($row['cells'][5])->toBe('done')
        ->and($row['cells'][4])->toBe('missed')
        ->and($row['value'])->toStartWith('১/');
});

it('describes the month with a bar for each week, leaving out empty blocks', function () {
    $page = app(ReportExporter::class)->month(CarbonImmutable::parse('2026-12-18'));

    expect($page['heading'])->toStartWith('মাসিক হিসাব: ডিসেম্বর')
        ->and($page['summary'])->toContain('পূর্ণ দিন:')
        ->and($page['blocks'][0]['heading'])->toBe('সপ্তাহভিত্তিক')
        ->and($page['blocks'][0]['rows'][0])->toHaveKeys(['label', 'value', 'ratio'])
        ->and(array_column($page['blocks'], 'heading'))->not->toContain('চলমান ধারাবাহিকতা');
});

it('describes the report in English when English is chosen', function () {
    app()->setLocale('en');

    expect(app(ReportExporter::class)->week(CarbonImmutable::parse('2026-12-18'))['heading'])->toStartWith('Weekly review:');
});
