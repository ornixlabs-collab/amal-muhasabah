<?php

use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Models\Reminder;
use App\Models\Setting;
use App\Services\BackupService;
use App\Support\BanglaNumber;
use Carbon\CarbonImmutable;
use Native\Mobile\Testing\Native;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-18 12:00', 'Asia/Dhaka'));
});

it('opens the prayer settings page', function () {
    Native::visit('/settings')->wait(0.2)->tap('open-prayer')->assertNavigatedTo('/prayer');
});

it('opens the reminder settings page', function () {
    Native::visit('/settings')->wait(0.2)->tap('open-reminders')->assertNavigatedTo('/reminders');
});

it('shows how many reminders are on', function () {
    $on = Reminder::query()->where('enabled', true)->count();

    Native::visit('/settings')->wait(0.2)
        ->assertSee(__('settings.reminders_on', ['n' => BanglaNumber::digits($on)]));
});

it('saves the theme and applies it to the phone', function () {
    $bridge = Native::fakeBridge()->respondTo('System.SetAppearance', []);

    Native::visit('/settings')->wait(0.2)->tap('theme-dark');

    expect(Setting::get('theme'))->toBe('dark');
    $bridge->assertCalled('System.SetAppearance');
});

it('turns sound, haptics and reduce motion on and off', function () {
    $screen = Native::visit('/settings')->wait(0.2);

    $screen->call('setSound', false);
    $screen->call('setHaptics', false);
    $screen->call('setReduceMotion', true);

    expect(config('amal.celebration.sound'))->toBeFalse()
        ->and(config('amal.haptics'))->toBeFalse()
        ->and(config('amal.motion.reduce_motion'))->toBeTrue();
});

it('changes the first day of the week', function () {
    Native::visit('/settings')->wait(0.2)->tap('week-start-1');

    expect(config('amal.week_starts_on'))->toBe(1);
});

it('asks where to save a backup and reports the result', function () {
    $bridge = Native::fakeBridge()->respondTo('AmalDevice.SaveFile', ['started' => true]);
    $screen = Native::visit('/settings')->wait(0.2);

    $screen->tap('backup-save');
    $bridge->assertCalled('AmalDevice.SaveFile', fn (array $params): bool => $params['name'] === 'amal-muhasabah-2026-12-18.json' && is_file($params['path']));

    $screen->call('backupSaved', true)->assertSee('ব্যাকআপ সংরক্ষিত হয়েছে');
    $screen->call('backupSaved', false)->assertSee('ব্যাকআপ সংরক্ষণ করা যায়নি');
});

it('restores a picked backup after confirmation', function () {
    $item = AmalItem::query()->where('key', 'fajr')->first();
    DailyLog::query()->create(['amal_item_id' => $item->id, 'date' => '2026-12-17', 'done' => true]);
    $file = app(BackupService::class)->writeExport()['path'];
    DailyLog::query()->delete();

    $screen = Native::visit('/settings')->wait(0.2);
    $screen->call('backupPicked', $file, 'backup.json')
        ->assertSee('"backup.json" থেকে ফেরত আনলে এই ফোনের বর্তমান সব তথ্য বদলে যাবে।');
    expect(DailyLog::query()->count())->toBe(0);

    $screen->tap('restore-yes');

    expect(DailyLog::query()->where('amal_item_id', $item->id)->value('done'))->toBeTrue();
    $screen->assertSee('ব্যাকআপ থেকে ফেরত আনুন');
});

it('explains why a picked file cannot be restored', function () {
    $file = storage_path('app/backups/not-a-backup.json');
    @mkdir(dirname($file), 0777, true);
    file_put_contents($file, '{"hello": "world"}');

    $screen = Native::visit('/settings')->wait(0.2);
    $screen->call('backupPicked', $file, 'not-a-backup.json');
    $screen->tap('restore-yes')->assertSee('এটি আমল মুহাসাবাহর ব্যাকআপ ফাইল নয়।');

    expect(AmalItem::query()->count())->toBeGreaterThan(0);
});

it('shares the week and month reports as PDF files', function () {
    $bridge = Native::fakeBridge()->respondTo('AmalDevice.SharePdf', ['shared' => true]);
    $screen = Native::visit('/settings')->wait(0.2);

    $screen->tap('report-week');
    $screen->tap('report-month')->assertSet('dataMessage', '');

    $bridge->assertCalled('AmalDevice.SharePdf', fn (array $params): bool => $params['name'] === 'amal-week-2026-12-18.pdf' && str_contains($params['report']['heading'], 'সাপ্তাহিক হিসাব'))
        ->assertCalled('AmalDevice.SharePdf', fn (array $params): bool => $params['name'] === 'amal-month-2026-12-18.pdf' && str_contains($params['report']['heading'], 'মাসিক হিসাব: ডিসেম্বর'));
});

it('says so when the report PDF cannot be made', function () {
    Native::fakeBridge()->respondTo('AmalDevice.SharePdf', ['shared' => false]);

    Native::visit('/settings')->wait(0.2)
        ->tap('report-week')
        ->assertSee('রিপোর্ট তৈরি করা গেল না। আবার চেষ্টা করুন।');
});

it('erases everything only after a second confirmation', function () {
    $item = AmalItem::query()->first();
    DailyLog::query()->create(['amal_item_id' => $item->id, 'date' => '2026-12-17', 'done' => true]);
    Setting::put('locale', 'bn');
    $screen = Native::visit('/settings')->wait(0.2);

    $screen->tap('reset-ask')->assertSee('সব মুছে ফেলবেন?')->assertSee('আগে একটি ব্যাকআপ রাখুন');
    expect(DailyLog::query()->count())->toBe(1);

    $screen->tap('reset-yes')->assertSee('সব মুছে নতুন করে শুরু হয়েছে');

    expect(DailyLog::query()->count())->toBe(0)
        ->and(AmalItem::query()->count())->toBeGreaterThan(0)
        ->and(Reminder::query()->where('key', 'prayer.fajr')->exists())->toBeTrue()
        ->and(Setting::get('locale'))->toBe('bn');
});

it('credits the sound clip on the credits page, and shows the app version in About', function () {
    Native::visit('/settings')->wait(0.2)
        ->assertSee(__('settings.about.version_by', ['version' => config('nativephp.version')]))
        ->tap('open-credits')
        ->assertNavigatedTo('/settings/credits');

    Native::visit('/settings/credits')
        ->assertSee(__('settings.about.credit_sound', ['credit' => config('amal.celebration.sound_credit')]))
        ->assertSee('আইকন: Lucide (ISC লাইসেন্স)')
        ->assertAccessible();
});

it('names Ornix Labs as the maker in About and on the credits page, with its logo', function () {
    Native::visit('/settings')->wait(0.2)->assertSee('Ornix Labs');

    Native::visit('/settings/credits')
        ->assertSee('তৈরি করেছে Ornix Labs')
        ->assertSee(__('settings.about.maker_tagline'));

    expect(public_path('images/ornix-labs.png'))->toBeFile();
});

it('keeps the settings screen accessible', function () {
    Native::visit('/settings')->wait(0.2)->assertAccessible();
});

it('chooses the Tahajjud alarm look and hands it to the phone', function () {
    $bridge = Native::fakeBridge()->respondTo('Reminders.Sync', ['synced' => true]);

    Native::visit('/settings')->wait(0.2)->tap('open-alarm')->assertNavigatedTo('/settings/choose/alarm');

    Native::visit('/settings/choose/alarm')->wait(0.2)
        ->tap('alarm-style-night')
        ->assertSee('স্লাইড করে বন্ধ — ঘুমের ঘোরে ভুল ছোঁয়ায় বন্ধ হবে না।');

    expect(Setting::get('alarm_style'))->toBe('night');
    $bridge->assertCalled('Reminders.Sync', fn (array $params): bool => $params['labels']['alarm']['style'] === 'night'
        && count($params['labels']['alarm']['quotes']) === 8
        && $params['labels']['alarm']['digits'] === '০১২৩৪৫৬৭৮৯');
});

it('previews the alarm page with today\'s date, Hijri date and Fajr time', function () {
    $bridge = Native::fakeBridge()->respondTo('Reminders.PreviewAlarm', ['opened' => true]);

    Native::visit('/settings/choose/alarm')->wait(0.2)->tap('alarm-style-pulse')->tap('alarm-preview');

    $bridge->assertCalled('Reminders.PreviewAlarm', fn (array $params): bool => $params['labels']['style'] === 'pulse'
        && $params['item']['title'] === 'তাহাজ্জুদের সময়'
        && str_contains($params['item']['detail'], '৯ রজব ১৪৪৮')
        && $params['item']['note'] === 'ফজর ৫:১৪');
});

it('keeps every choice page accessible', function (string $choice) {
    Native::visit("/settings/choose/{$choice}")->wait(0.2)->assertAccessible();
})->with(['today', 'tab', 'alarm']);

it('opens the Today look for a choice it does not know', function () {
    Native::visit('/settings/choose/nonsense')->wait(0.2)->assertSee(__('app.today_style_hints.arc'));
});

it('offers to save a backup from the erase sheet before erasing', function () {
    $item = AmalItem::query()->first();
    DailyLog::query()->create(['amal_item_id' => $item->id, 'date' => '2026-12-17', 'done' => true]);
    $bridge = Native::fakeBridge()->respondTo('AmalDevice.SaveFile', ['started' => true]);

    Native::visit('/settings')->wait(0.2)->tap('reset-ask')->tap('reset-backup-first');

    $bridge->assertCalled('AmalDevice.SaveFile');
    expect(DailyLog::query()->count())->toBe(1);
});
