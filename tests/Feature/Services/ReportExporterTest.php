<?php

use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Services\ReportExporter;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-18 12:00', 'Asia/Dhaka'));
});

it('writes the week as plain text with each amal and its score', function () {
    $fajr = AmalItem::query()->where('key', 'fajr')->first();
    DailyLog::query()->create(['amal_item_id' => $fajr->id, 'date' => '2026-12-17', 'done' => true]);

    $text = app(ReportExporter::class)->week(CarbonImmutable::parse('2026-12-18'));

    expect($text)->toStartWith('সাপ্তাহিক হিসাব:')
        ->toContain('অর্জন:')
        ->toContain('◆ '.$fajr->category->label())
        ->toContain($fajr->name.' — ১/')
        ->toEndWith('— আমল মুহাসাবাহ');
});

it('writes the month with its weeks', function () {
    $text = app(ReportExporter::class)->month(CarbonImmutable::parse('2026-12-18'));

    expect($text)->toStartWith('মাসিক হিসাব: ডিসেম্বর')
        ->toContain('পূর্ণ দিন:')
        ->toContain('সপ্তাহভিত্তিক:');
});

it('writes the report in English when English is chosen', function () {
    app()->setLocale('en');

    expect(app(ReportExporter::class)->week(CarbonImmutable::parse('2026-12-18')))->toStartWith('Weekly review:');
});
