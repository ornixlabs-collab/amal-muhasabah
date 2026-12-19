<?php

use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Models\WeeklyMuhasabah;
use App\Services\MuhasabahService;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    AmalItem::query()->delete();
    // Friday, last day of the week Sat 2026-12-19 – Fri 2026-12-25.
    $this->travelTo(CarbonImmutable::parse('2026-12-25 20:00', 'Asia/Dhaka'));
    $this->muhasabah = app(MuhasabahService::class);
});

function reflection(array $overrides = []): array
{
    return [
        'heart_rating' => 4,
        'went_well' => 'ফজর জামাতে পড়েছি',
        'shortfalls' => 'তাহাজ্জুদে ঘাটতি',
        'tawbah' => 'আস্তাগফিরুল্লাহ',
        'resolutions' => ['সকালের আযকার', 'কুরআন ২ পৃষ্ঠা', ''],
        'learned' => 'সবর',
        ...$overrides,
    ];
}

it('returns an unsaved entry for a week with no muhasabah yet', function () {
    $entry = $this->muhasabah->forWeek(CarbonImmutable::parse('2026-12-23'));

    expect($entry->exists)->toBeFalse()
        ->and($entry->week_start->toDateString())->toBe('2026-12-19')
        ->and($entry->resolutions)->toBe(['', '', '']);
});

it('saves a reflection keyed to the start of its week with a score snapshot', function () {
    $fajr = AmalItem::factory()->create();
    DailyLog::factory()->for($fajr, 'item')->create(['date' => '2026-12-20', 'done' => true]);

    $entry = $this->muhasabah->save(CarbonImmutable::parse('2026-12-24'), reflection());

    expect($entry->week_start->toDateString())->toBe('2026-12-19')
        ->and($entry->heart_rating)->toBe(4)
        ->and($entry->resolutions)->toBe(['সকালের আযকার', 'কুরআন ২ পৃষ্ঠা', ''])
        ->and($entry->score_done)->toBe(1)
        ->and($entry->score_due)->toBe(7);
});

it('updates the same week instead of adding another', function () {
    $this->muhasabah->save(CarbonImmutable::parse('2026-12-19'), reflection());
    $this->muhasabah->save(CarbonImmutable::parse('2026-12-25'), reflection(['learned' => 'শোকর']));

    expect(WeeklyMuhasabah::count())->toBe(1)
        ->and(WeeklyMuhasabah::sole()->learned)->toBe('শোকর');
});

it('keeps exactly three resolutions, trimmed', function () {
    $entry = $this->muhasabah->save(CarbonImmutable::parse('2026-12-25'), reflection(['resolutions' => ['  ক  ', 'খ']]));

    expect($entry->resolutions)->toBe(['ক', 'খ', '']);
});

it('rejects a heart rating outside one to five', function (int $rating) {
    $this->muhasabah->save(CarbonImmutable::parse('2026-12-25'), reflection(['heart_rating' => $rating]));
})->with([0, 6])->throws(ValidationException::class);

it('allows the heart rating to be left empty', function () {
    $entry = $this->muhasabah->save(CarbonImmutable::parse('2026-12-25'), reflection(['heart_rating' => null]));

    expect($entry->heart_rating)->toBeNull();
});

it('refuses to write a muhasabah for a week that has not started', function () {
    $this->muhasabah->save(CarbonImmutable::parse('2026-12-27'), reflection());
})->throws(InvalidArgumentException::class);

it('lists past entries newest first', function () {
    $this->muhasabah->save(CarbonImmutable::parse('2026-12-10'), reflection());
    $this->muhasabah->save(CarbonImmutable::parse('2026-12-25'), reflection());
    $this->muhasabah->save(CarbonImmutable::parse('2026-12-15'), reflection());

    expect($this->muhasabah->history()->map(fn ($entry) => $entry->week_start->toDateString())->all())
        ->toBe(['2026-12-19', '2026-12-12', '2026-12-05']);
});
