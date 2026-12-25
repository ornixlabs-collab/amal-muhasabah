<?php

use App\Data\PlannedReminder;
use App\Enums\ReminderKind;
use App\Models\AmalItem;
use App\Models\Reminder;
use App\Services\AmalLogger;
use App\Services\ReminderPlanner;
use Carbon\CarbonImmutable;

/**
 * @return array<string, PlannedReminder>
 */
function planAt(string $now, int $days = 1): array
{
    $plan = app(ReminderPlanner::class)->plan(CarbonImmutable::parse($now, 'Asia/Dhaka'), $days);

    return collect($plan)->keyBy('id')->all();
}

it('seeds the built-in reminders with Tahajjud and the Friday dua hour off', function () {
    expect(Reminder::query()->count())->toBe(16)
        ->and(Reminder::query()->where('key', 'tahajjud')->value('enabled'))->toBeFalse()
        ->and(Reminder::query()->where('key', 'jumuah_dua')->value('enabled'))->toBeFalse();
});

it('plans the five prayers at their times with a done button for the matching amal', function () {
    $plan = planAt('2026-12-18 00:30');

    expect($plan['prayer.fajr@2026-12-18']->at->format('H:i'))->toBe('05:14')
        ->and($plan['prayer.fajr@2026-12-18']->title)->toBe('ফজরের সময় হয়েছে')
        ->and($plan['prayer.fajr@2026-12-18']->body)->toBe('ফজর — ৫:১৪')
        ->and($plan['prayer.fajr@2026-12-18']->amalItemId)->toBe(AmalItem::query()->where('key', 'fajr')->value('id'))
        ->and($plan['prayer.isha@2026-12-18']->channel)->toBe('prayer');
});

it('rings early by the chosen offset', function () {
    Reminder::query()->where('key', 'prayer.asr')->update(['offset_minutes' => 10]);

    $asr = planAt('2026-12-18 00:30')['prayer.asr@2026-12-18'];

    expect($asr->at->format('H:i'))->toBe('15:29')
        ->and($asr->title)->toBe('১০ মিনিট পর আসর');
});

it('skips times that have passed and disabled reminders', function () {
    Reminder::query()->where('key', 'prayer.isha')->update(['enabled' => false]);

    $plan = planAt('2026-12-18 13:00');

    expect($plan)->not->toHaveKey('prayer.fajr@2026-12-18')
        ->and($plan)->toHaveKey('prayer.asr@2026-12-18')
        ->and($plan)->not->toHaveKey('prayer.isha@2026-12-18');
});

it('sets the Tahajjud alarm to the last third of the night, or a set time', function () {
    $tahajjud = Reminder::query()->where('key', 'tahajjud')->first();
    $tahajjud->update(['enabled' => true]);

    $auto = planAt('2026-12-18 20:00')['tahajjud@2026-12-18'];
    expect($auto->at->format('Y-m-d H:i'))->toBe('2026-12-19 02:08')
        ->and($auto->channel)->toBe('alarm');

    $tahajjud->update(['mode' => 'fixed', 'time' => '03:45']);
    expect(planAt('2026-12-18 20:00', 2)['tahajjud@2026-12-19']->at->format('Y-m-d H:i'))->toBe('2026-12-19 03:45');
});

it('rings a fixed-time alarm at the next time that clock time comes, even later today', function () {
    Reminder::query()->where('key', 'tahajjud')->update(['enabled' => true, 'mode' => 'fixed', 'time' => '09:10']);

    $next = collect(planAt('2026-12-19 08:50'))->first(fn ($item): bool => str_starts_with($item->id, 'tahajjud@'));

    expect($next->at->format('Y-m-d H:i'))->toBe('2026-12-19 09:10');
});

it('reminds of the adhkar after Fajr and Asr', function () {
    $plan = planAt('2026-12-18 00:30');

    expect($plan['morning_adhkar@2026-12-18']->at->format('H:i'))->toBe('05:34')
        ->and($plan['evening_adhkar@2026-12-18']->at->format('H:i'))->toBe('15:59');
});

it('asks for the nightly muhasabah only while amal are left today', function () {
    expect(planAt('2026-12-18 12:00'))->toHaveKey('nightly_muhasabah@2026-12-18');

    $today = CarbonImmutable::parse('2026-12-18 12:00', 'Asia/Dhaka');
    $this->travelTo($today);
    foreach (AmalItem::activeInJournalOrder()->filter->isScheduledOn($today) as $item) {
        app(AmalLogger::class)->toggle($item, $today);
    }

    expect(planAt('2026-12-18 12:00'))->not->toHaveKey('nightly_muhasabah@2026-12-18');
});

it('reminds of the weekly muhasabah on Friday and the fasts the evening before', function () {
    $plan = planAt('2026-12-18 00:30', 7);

    expect($plan['weekly_muhasabah@2026-12-18']->route)->toBe('/week/2026-12-12/muhasabah')
        ->and($plan)->toHaveKey('sunnah_fast@2026-12-20')
        ->and($plan)->toHaveKey('sunnah_fast@2026-12-23')
        ->and($plan)->not->toHaveKey('sunnah_fast@2026-12-21')
        ->and($plan['sunnah_fast@2026-12-20']->body)->toContain('সোমবার');
});

it('reminds of the white days the evening before the 13th, 14th and 15th', function () {
    $keys = array_keys(array_filter(planAt('2026-12-18 00:30', 7), fn (PlannedReminder $item): bool => str_starts_with($item->id, 'white_days@')));

    expect($keys)->toBe(['white_days@2026-12-21', 'white_days@2026-12-22', 'white_days@2026-12-23']);
});

it('plans custom reminders for an amal on the days it is due', function () {
    $item = AmalItem::query()->where('key', 'tilawah')->first();
    Reminder::query()->create(['key' => 'custom.1', 'kind' => ReminderKind::Custom, 'amal_item_id' => $item->id, 'time' => '07:00', 'sort_order' => 99]);

    $custom = planAt('2026-12-18 00:30')['custom.1@2026-12-18'];

    expect($custom->title)->toBe($item->name)
        ->and($custom->amalItemId)->toBe($item->id)
        ->and($custom->toArray())->toMatchArray(['channel' => 'reminder', 'date' => '2026-12-18', 'at' => CarbonImmutable::parse('2026-12-18 07:00', 'Asia/Dhaka')->getTimestampMs()]);
});

it('returns the week in time order', function () {
    $times = array_map(fn (PlannedReminder $item): int => $item->at->getTimestamp(), array_values(planAt('2026-12-18 00:30', 7)));

    expect($times)->toBe(collect($times)->sort()->values()->all())
        ->and(count($times))->toBeGreaterThan(40);
});

it('gives the Tahajjud alarm its date, Hijri date and Fajr lines', function () {
    Reminder::query()->where('key', 'tahajjud')->update(['enabled' => true]);

    $alarm = planAt('2026-12-18 20:00')['tahajjud@2026-12-18']->toArray();

    expect($alarm['detail'])->toContain('১০ রজব ১৪৪৮')
        ->and($alarm['note'])->toStartWith('ফজর ৫:');
});

it('keeps the same verses and hadiths in both languages', function () {
    $bengali = trans('alarm.quotes', [], 'bn');
    $english = trans('alarm.quotes', [], 'en');

    expect($bengali)->toHaveCount(count($english))
        ->and(array_column($bengali, 'ar'))->toBe(array_column($english, 'ar'));
});

it('opens the azan page only at the prayer time itself, not for an early reminder', function () {
    Reminder::query()->where('key', 'prayer.asr')->update(['offset_minutes' => 10]);

    $plan = planAt('2026-12-18 00:30');

    expect($plan['prayer.maghrib@2026-12-18']->toArray())->toMatchArray(['adhan' => 'maghrib'])
        ->and($plan['prayer.maghrib@2026-12-18']->detail)->toContain('৯ রজব ১৪৪৮')
        ->and($plan['prayer.maghrib@2026-12-18']->note)->toStartWith('৫:')
        ->and($plan['prayer.asr@2026-12-18']->adhan)->toBeNull();
});
