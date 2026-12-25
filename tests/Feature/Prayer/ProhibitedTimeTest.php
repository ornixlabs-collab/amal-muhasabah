<?php

use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Services\HomeWidget;
use App\Services\PrayerTimeService;
use App\Services\ProhibitedTimeService;
use Carbon\CarbonImmutable;
use Native\Mobile\Testing\Native;

/**
 * Today's prayer time in Dhaka, shifted by $minutes.
 */
function prayerMoment(string $name, int $minutes = 0): CarbonImmutable
{
    return app(PrayerTimeService::class)
        ->forDate(CarbonImmutable::parse('2026-12-19 12:00', 'Asia/Dhaka'))
        ->at($name)
        ->addMinutes($minutes);
}

function tickPrayer(string $key, CarbonImmutable $at): void
{
    test()->travelTo($at);
    DailyLog::create(['date' => '2026-12-19', 'amal_item_id' => AmalItem::where('key', $key)->value('id'), 'done' => true]);
}

it('finds the strict sunrise, zawal and sunset windows', function (string $prayer, int $offset, string $kind) {
    $window = app(ProhibitedTimeService::class)->at(prayerMoment($prayer, $offset));

    expect($window?->kind)->toBe($kind)
        ->and($window->isStrict())->toBeTrue();
})->with([
    'just after sunrise' => ['sunrise', 5, 'sunrise'],
    'just before Dhuhr' => ['dhuhr', -5, 'zawal'],
    'just before Maghrib' => ['maghrib', -10, 'sunset'],
]);

it('finds no window at ordinary times', function (string $prayer, int $offset) {
    expect(app(ProhibitedTimeService::class)->at(prayerMoment($prayer, $offset)))->toBeNull();
})->with([
    'well after sunrise' => ['sunrise', 30],
    'after Dhuhr' => ['dhuhr', 5],
    'Asr not yet prayed' => ['asr', 10],
    'after Maghrib' => ['maghrib', 5],
    'Fajr not yet prayed' => ['fajr', 10],
]);

it('keeps nafl back after Fajr is prayed, until sunrise', function () {
    tickPrayer('fajr', prayerMoment('fajr', 10));

    $window = app(ProhibitedTimeService::class)->at(prayerMoment('fajr', 20));

    expect($window?->kind)->toBe('after_fajr')
        ->and($window->isStrict())->toBeFalse()
        ->and($window->end->equalTo(prayerMoment('sunrise')))->toBeTrue();
});

it('keeps nafl back after Asr is prayed, then hands over to the sunset window', function () {
    tickPrayer('asr', prayerMoment('asr', 5));

    $service = app(ProhibitedTimeService::class);

    expect($service->at(prayerMoment('asr', 10))?->kind)->toBe('after_asr')
        ->and($service->at(prayerMoment('maghrib', -5))?->kind)->toBe('sunset');
});

it('shows the prohibited time on Today with when it ends', function () {
    $this->travelTo(prayerMoment('sunrise', 5));

    Native::visit('/')
        ->assertSee(__('prayer.prohibited.strict'))
        ->assertSee(__('prayer.prohibited.sunrise'));
});

it('does not tick a nafl prayer during a prohibited time', function () {
    $this->travelTo(prayerMoment('sunrise', 5));
    $duha = AmalItem::where('key', 'duha')->sole();

    Native::visit('/')->call('toggle', $duha->id);

    expect(DailyLog::where('amal_item_id', $duha->id)->where('done', true)->exists())->toBeFalse();
});

it('still ticks a fard prayer during a prohibited time', function () {
    $this->travelTo(prayerMoment('maghrib', -5));
    $asr = AmalItem::where('key', 'asr')->sole();

    Native::visit('/')->call('toggle', $asr->id);

    expect(DailyLog::where('amal_item_id', $asr->id)->where('done', true)->exists())->toBeTrue();
});

it('sends the prohibited windows to the home-screen widget', function () {
    $day = app(HomeWidget::class)->payload(prayerMoment('dhuhr', -60))['days'][0];

    expect(collect($day['prohibited'])->pluck('kind')->all())->toContain('sunrise', 'zawal', 'sunset')
        ->and($day['prohibited'][0])->toHaveKeys(['kind', 'label', 'start', 'end']);
});
