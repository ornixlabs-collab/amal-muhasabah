<?php

use App\Enums\AmalCategory;
use App\Models\AmalItem;
use App\Services\ChecklistService;
use App\Services\HomeWidget;
use App\Services\JumuahService;
use App\Services\PrayerTimeService;
use Carbon\CarbonImmutable;
use Native\Mobile\Testing\Native;

/**
 * A prayer time in Dhaka on Friday 2026-12-25 (or another day), shifted by $minutes.
 */
function fridayMoment(string $name, int $minutes = 0, string $date = '2026-12-25'): CarbonImmutable
{
    return app(PrayerTimeService::class)
        ->forDate(CarbonImmutable::parse($date.' 12:00', 'Asia/Dhaka'))
        ->at($name)
        ->addMinutes($minutes);
}

it('adds the Friday sunnah to the checklist on Fridays only', function () {
    $keysOn = fn (string $date): array => collect(app(ChecklistService::class)->forDate(CarbonImmutable::parse($date, 'Asia/Dhaka')))
        ->firstWhere('category', AmalCategory::Jumuah)?->entries ?? [];

    expect($keysOn('2026-12-25'))->toHaveCount(5)
        ->and($keysOn('2026-12-24'))->toBeEmpty();
});

it('calls Dhuhr Jumuah on Fridays for those who pray it', function () {
    $service = app(JumuahService::class);

    expect($service->prayerName('dhuhr', fridayMoment('dhuhr')))->toBe('jumuah')
        ->and($service->prayerName('dhuhr', fridayMoment('dhuhr', 0, '2026-12-24')))->toBe('dhuhr')
        ->and($service->prayerName('asr', fridayMoment('asr')))->toBe('asr');

    $service->setPrays(false);

    expect($service->prayerName('dhuhr', fridayMoment('dhuhr')))->toBe('dhuhr');
});

it('splits a Friday into getting ready, leaving and the hour of acceptance', function (string $prayer, int $offset, ?string $kind) {
    expect(app(JumuahService::class)->partAt(fridayMoment($prayer, $offset))['kind'] ?? null)->toBe($kind);
})->with([
    'morning' => ['fajr', 60, 'prepare'],
    'before Jumuah' => ['dhuhr', -30, 'leave'],
    'after Jumuah' => ['dhuhr', 30, null],
    'after Asr' => ['asr', 20, 'dua'],
    'after Maghrib' => ['maghrib', 5, null],
]);

it('shows the Jumuah badge and name on Today', function () {
    $this->travelTo(fridayMoment('dhuhr', -30));

    Native::visit('/')
        ->assertSee(__('prayer.jumuah.day').' · '.__('prayer.jumuah.leave'))
        ->assertSee(__('prayer.names.jumuah'))
        ->assertSee(__('amal_defaults.jumuah_ghusl.name'));
});

it('shows no Jumuah badge on other days', function () {
    $this->travelTo(fridayMoment('dhuhr', -30, '2026-12-24'));

    Native::visit('/')->assertDontSee(__('prayer.jumuah.day'));
});

it('turns the Friday sunnah off with the mode', function () {
    $this->travelTo(fridayMoment('dhuhr', -30));

    Native::visit('/prayer')->call('setJumuahMode', false);

    expect(AmalItem::where('category', AmalCategory::Jumuah)->where('is_active', true)->exists())->toBeFalse()
        ->and(app(JumuahService::class)->isJumuah(fridayMoment('dhuhr')))->toBeFalse();

    Native::visit('/')->assertDontSee(__('prayer.jumuah.day'));
});

it('sends Jumuah to the home-screen widget on Fridays', function () {
    $payload = app(HomeWidget::class)->payload(fridayMoment('dhuhr', -30));
    [$friday, $saturday] = $payload['days'];

    expect($friday['prayers'][1]['key'])->toBe('jumuah')
        ->and($friday['jumuah']['day'])->toBe(__('prayer.jumuah.day'))
        ->and(collect($friday['jumuah']['parts'])->pluck('label')->all())->toBe([__('prayer.jumuah.prepare'), __('prayer.jumuah.leave'), __('prayer.jumuah.dua')])
        ->and($friday['jumuah']['sunnah'])->not->toBe('')
        ->and($saturday['jumuah'])->toBeNull()
        ->and($saturday['prayers'][1]['key'])->toBe('dhuhr');
});
