<?php

use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Services\HomeWidget;
use App\Services\ReminderScheduler;
use Carbon\CarbonImmutable;
use Native\Mobile\Testing\Native;

beforeEach(function () {
    // Saturday 19 December 2026, mid-morning in Dhaka.
    $this->travelTo(CarbonImmutable::parse('2026-12-19 10:00', 'Asia/Dhaka'));
});

it('gives the widgets today and tomorrow, each with its five prayers and Hijri date', function () {
    $payload = app(HomeWidget::class)->payload(CarbonImmutable::parse('2026-12-19 10:00', 'Asia/Dhaka'));

    expect($payload['days'])->toHaveCount(2)
        ->and($payload['days'][0]['date'])->toBe('2026-12-19')
        ->and($payload['days'][1]['date'])->toBe('2026-12-20')
        ->and($payload['days'][0]['hijri'])->toBe('১০ রজব ১৪৪৮')
        ->and(array_column($payload['days'][0]['prayers'], 'key'))->toBe(['fajr', 'dhuhr', 'asr', 'maghrib', 'isha'])
        ->and($payload['days'][0]['prayers'][0]['name'])->toBe('ফজর')
        ->and($payload['days'][0]['prayers'][0]['time'])->toMatch('/^[০-৯]{1,2}:[০-৯]{2}$/u')
        ->and($payload['location'])->not->toBeEmpty()
        ->and($payload['left'])->toContain('%s');
});

it('gives each day its sunrise and sunset, sunset being maghrib', function () {
    $payload = app(HomeWidget::class)->payload(CarbonImmutable::now());
    $today = $payload['days'][0];

    expect($today['sunrise']['at'])->toBeGreaterThan($today['prayers'][0]['at'])
        ->and($today['sunrise']['at'])->toBeLessThan($today['prayers'][1]['at'])
        ->and($today['sunset']['at'])->toBe($today['prayers'][3]['at'])
        ->and($today['sunrise']['time'])->toMatch('/^[০-৯]{1,2}:[০-৯]{2}$/u')
        ->and($payload['sunrise'])->toBe('সূর্যোদয়')
        ->and($payload['hours'])->toBe('ঘণ্টা')
        ->and($payload['minutes'])->toBe('মিনিট');
});

it('gives the widget the parts of the day for its clock', function () {
    $payload = json_decode(json_encode(app(HomeWidget::class)->payload(CarbonImmutable::now())), true);

    expect($payload['periods'])->toMatchArray(['0' => 'রাত', '4' => 'ভোর', '12' => 'দুপুর'])
        ->and($payload['minute_suffix'])->toBe('মিনিট');

    app()->setLocale('en');
    $english = json_decode(json_encode(app(HomeWidget::class)->payload(CarbonImmutable::now())), true);

    expect($english['periods'])->toBe([])
        ->and($english['minute_suffix'])->toBe('');
});

it('gives each prayer its moment in milliseconds, in order', function () {
    $prayers = app(HomeWidget::class)->payload(CarbonImmutable::now())['days'][0]['prayers'];
    $moments = array_column($prayers, 'at');

    expect($moments)->toBe(collect($moments)->sort()->values()->all())
        ->and($moments[0])->toBeGreaterThan(CarbonImmutable::parse('2026-12-19 04:00', 'Asia/Dhaka')->getTimestampMs())
        ->and($moments[4])->toBeLessThan(CarbonImmutable::parse('2026-12-19 20:00', 'Asia/Dhaka')->getTimestampMs());
});

it('marks the fard prayers done today and counts the day', function () {
    $fajr = AmalItem::query()->where('key', 'fajr')->sole();
    DailyLog::query()->create(['amal_item_id' => $fajr->id, 'date' => '2026-12-19', 'done' => true]);

    $today = app(HomeWidget::class)->payload(CarbonImmutable::now())['days'][0];
    $tomorrow = app(HomeWidget::class)->payload(CarbonImmutable::now())['days'][1];

    expect($today['prayers'][0]['done'])->toBeTrue()
        ->and($today['prayers'][1]['done'])->toBeFalse()
        ->and($today['done'])->toBe(1)
        ->and($today['total'])->toBeGreaterThan(5)
        ->and($tomorrow['done'])->toBe(0)
        ->and($tomorrow['prayers'][0]['done'])->toBeFalse();
});

it('speaks English when the app does', function () {
    app()->setLocale('en');

    $payload = app(HomeWidget::class)->payload(CarbonImmutable::now());

    expect($payload['days'][0]['prayers'][2]['name'])->toBe('Asr')
        ->and($payload['days'][0]['hijri'])->toBe('10 Rajab 1448')
        ->and($payload['left'])->toBe('%s left');
});

it('refreshes the widgets when an amal is ticked today', function () {
    $widget = Mockery::mock(HomeWidget::class);
    $widget->shouldReceive('push')->atLeast()->once();
    app()->instance(HomeWidget::class, $widget);
    $fajr = AmalItem::query()->where('key', 'fajr')->sole();

    Native::visit('/')->tap("amal-{$fajr->id}");
});

it('refreshes the widgets whenever reminders sync', function () {
    $widget = Mockery::mock(HomeWidget::class);
    $widget->shouldReceive('push')->once();
    app()->instance(HomeWidget::class, $widget);

    app(ReminderScheduler::class)->sync();
});
