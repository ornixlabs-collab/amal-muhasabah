<?php

use App\Data\PlannedReminder;
use App\Enums\AmalCategory;
use App\Models\AmalItem;
use App\Services\ChecklistService;
use App\Services\HomeWidget;
use App\Services\JumuahService;
use App\Services\PrayerTimeService;
use App\Services\ReminderPlanner;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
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

it('ends the Jumuah look at Friday Maghrib, as the Islamic day ends', function () {
    $this->travelTo(fridayMoment('maghrib', 5));

    Native::visit('/')->assertDontSee(__('prayer.jumuah.day'));
});

it('starts the night of Jumuah at Thursday Maghrib with Al-Kahf', function () {
    $this->travelTo(fridayMoment('maghrib', 10, '2026-12-24'));

    Native::visit('/')->assertSee(__('prayer.jumuah.night').' · '.__('prayer.jumuah.kahf'));
});

it('shows nothing on Thursday before Maghrib', function () {
    $this->travelTo(fridayMoment('maghrib', -10, '2026-12-24'));

    Native::visit('/')
        ->assertDontSee(__('prayer.jumuah.night'))
        ->assertDontSee(__('prayer.jumuah.day'));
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
        ->and($friday['jumuah']['start'])->toBe(fridayMoment('maghrib', 0, '2026-12-24')->getTimestampMs())
        ->and($friday['jumuah']['end'])->toBe(fridayMoment('maghrib')->getTimestampMs())
        ->and($saturday['jumuah'])->toBeNull()
        ->and($saturday['prayers'][1]['key'])->toBe('dhuhr');
});

/**
 * The Jumuah reminder planned from Wednesday 2026-12-23 noon, over 4 days.
 *
 * @return Collection<int, PlannedReminder>
 */
function jumuahReminders(): Collection
{
    return collect(app(ReminderPlanner::class)->plan(fridayMoment('dhuhr', 0, '2026-12-23'), 4))
        ->filter(fn (PlannedReminder $planned): bool => str_starts_with($planned->id, 'jumuah_'))
        ->values();
}

it('sends one Thursday-night note with all of the Jumuah sunnah, Al-Kahf first', function () {
    $planned = jumuahReminders();

    expect($planned)->toHaveCount(1)
        ->and($planned[0]->at->format('Y-m-d H:i'))->toBe('2026-12-24 20:30')
        ->and($planned[0]->title)->toBe(__('reminders.texts.jumuah_sunnah_title'))
        ->and($planned[0]->body)->toStartWith(__('amal_defaults.jumuah_kahf.name'))
        ->and($planned[0]->body)->toContain(__('amal_defaults.jumuah_ghusl.name'), __('amal_defaults.jumuah_dua.name'))
        ->and($planned[0]->amalItemId)->toBeNull();
});

it('sends no Jumuah note with Jumuah mode off', function () {
    app(JumuahService::class)->setOn(false);

    expect(jumuahReminders())->toBeEmpty();
});

it('shows the Jumuah reminder in reminder settings', function () {
    Native::visit('/reminders')->wait(0.2)
        ->assertSee(__('reminders.sections.jumuah'))
        ->assertSee(__('reminders.names.jumuah_sunnah'));
});

it('sends the night of Jumuah to the widget on Thursday', function () {
    $thursday = app(HomeWidget::class)->payload(fridayMoment('maghrib', 10, '2026-12-24'))['days'][0];

    expect($thursday['jumuah']['day'])->toBe(__('prayer.jumuah.night'))
        ->and($thursday['jumuah']['start'])->toBe(fridayMoment('maghrib', 0, '2026-12-24')->getTimestampMs())
        ->and($thursday['jumuah']['parts'][0]['label'])->toBe(__('prayer.jumuah.kahf'))
        ->and($thursday['prayers'][1]['key'])->toBe('dhuhr');
});
