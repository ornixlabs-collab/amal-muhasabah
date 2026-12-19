<?php

use App\Exceptions\BackupException;
use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Models\Setting;
use App\Services\BackupService;

it('round-trips every table through a backup', function () {
    $item = AmalItem::query()->where('key', 'fajr')->first();
    DailyLog::query()->create(['amal_item_id' => $item->id, 'date' => '2026-12-17', 'done' => true]);
    Setting::put('hijri_adjust', 1);
    $service = app(BackupService::class);
    $json = json_encode($service->export());

    $service->reset();
    expect(DailyLog::query()->count())->toBe(0);

    $restored = $service->restore($json);

    expect($restored)->toBeGreaterThan(1)
        ->and(DailyLog::query()->where('amal_item_id', $item->id)->value('done'))->toBeTrue()
        ->and(Setting::get('hijri_adjust'))->toBe(1);
});

it('keeps this phone\'s language and bar style when restoring', function () {
    $service = app(BackupService::class);
    Setting::put('tab_style', 'classic');
    $backup = $service->export();
    Setting::put('locale', 'en');
    Setting::put('tab_style', 'pill');

    $service->restore(json_encode($backup));

    expect(Setting::get('tab_style'))->toBe('pill');
});

it('rejects files that are not a usable backup', function (string $json, string $message) {
    $before = AmalItem::query()->count();

    expect(fn () => app(BackupService::class)->restore($json))->toThrow(BackupException::class, $message);
    expect(AmalItem::query()->count())->toBe($before);
})->with([
    'not json' => ['{oops', 'এটি ব্যাকআপ ফাইল নয়।'],
    'other json' => ['{"hello":1}', 'এটি আমল মুহাসাবাহর ব্যাকআপ ফাইল নয়।'],
    'newer version' => ['{"format":"amal-muhasabah-backup","version":99,"tables":{"amal_items":[]}}', 'ব্যাকআপটি অ্যাপের নতুন সংস্করণে তৈরি।'],
    'nested values' => ['{"format":"amal-muhasabah-backup","version":1,"tables":{"amal_items":[{"id":{"x":1}}]}}', 'এটি আমল মুহাসাবাহর ব্যাকআপ ফাইল নয়।'],
    'no amal table' => ['{"format":"amal-muhasabah-backup","version":1,"tables":{}}', 'এটি আমল মুহাসাবাহর ব্যাকআপ ফাইল নয়।'],
]);

it('leaves the data untouched when a restore fails halfway', function () {
    $service = app(BackupService::class);
    $backup = $service->export();
    $backup['tables']['daily_logs'] = [['amal_item_id' => 99999, 'date' => '2026-12-17', 'done' => 1]];
    $before = AmalItem::query()->count();

    expect(fn () => $service->restore(json_encode($backup)))->toThrow(BackupException::class, 'এটি আমল মুহাসাবাহর ব্যাকআপ ফাইল নয়।');
    expect(AmalItem::query()->count())->toBe($before);
});
