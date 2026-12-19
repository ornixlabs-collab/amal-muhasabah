<?php

use App\Enums\Badge;
use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Models\Milestone;
use App\Models\WeeklyMuhasabah;
use App\Services\MilestoneService;
use Carbon\CarbonImmutable;

beforeEach(function () {
    AmalItem::query()->delete();
    $this->travelTo(CarbonImmutable::parse('2026-12-25 20:00', 'Asia/Dhaka'));
    $this->milestones = app(MilestoneService::class);
});

function keyed(string $key, ?Closure $state = null): AmalItem
{
    $factory = AmalItem::factory();

    return ($state ? $state($factory) : $factory)->create(['key' => $key]);
}

function daysBack(int $count): array
{
    return array_map(fn (int $i): string => CarbonImmutable::parse('2026-12-25')->subDays($i)->toDateString(), range(0, $count - 1));
}

function statusOf(array $statuses, Badge $badge)
{
    return collect($statuses)->firstOrFail(fn ($status): bool => $status->badge === $badge);
}

it('lists every badge, locked, with progress toward its target', function () {
    $tilawah = keyed('tilawah', fn ($f) => $f->counter(2, 'পৃষ্ঠা'));
    DailyLog::factory()->for($tilawah, 'item')->create(['date' => '2026-12-24', 'count' => 150]);
    DailyLog::factory()->for($tilawah, 'item')->create(['date' => '2026-12-25', 'count' => 152]);

    $statuses = $this->milestones->evaluate();
    $quran = statusOf($statuses, Badge::QuranKhatm);

    expect($statuses)->toHaveCount(count(Badge::cases()))
        ->and($quran->progress)->toBe(302)
        ->and($quran->target)->toBe(604)
        ->and($quran->isUnlocked())->toBeFalse();
});

it('unlocks a badge once its target is reached and keeps the first unlock date', function () {
    $tahajjud = keyed('tahajjud');
    foreach (daysBack(7) as $date) {
        DailyLog::factory()->for($tahajjud, 'item')->create(['date' => $date, 'done' => true]);
    }

    $status = statusOf($this->milestones->evaluate(), Badge::Tahajjud7);

    expect($status->isUnlocked())->toBeTrue()
        ->and($status->unlockedOn->toDateString())->toBe('2026-12-25')
        ->and($status->isNew)->toBeTrue();

    $this->travelTo(CarbonImmutable::parse('2026-12-27 09:00', 'Asia/Dhaka'));
    $again = statusOf($this->milestones->evaluate(), Badge::Tahajjud7);

    expect($again->unlockedOn->toDateString())->toBe('2026-12-25')
        ->and(Milestone::count())->toBe(1);
});

it('stays unlocked after the streak breaks or the amal is removed', function () {
    Milestone::factory()->create(['key' => Badge::Fajr40, 'unlocked_on' => '2026-11-01', 'seen_at' => now()]);

    $status = statusOf($this->milestones->evaluate(), Badge::Fajr40);

    expect($status->isUnlocked())->toBeTrue()
        ->and($status->progress)->toBe(40)
        ->and($status->isNew)->toBeFalse();
});

it('needs both morning and evening adhkar for a month in a row', function () {
    $morning = keyed('morning_adhkar');
    $evening = keyed('evening_adhkar');
    foreach (daysBack(30) as $date) {
        DailyLog::factory()->for($morning, 'item')->create(['date' => $date, 'done' => true]);
    }
    foreach (daysBack(12) as $date) {
        DailyLog::factory()->for($evening, 'item')->create(['date' => $date, 'done' => true]);
    }

    expect(statusOf($this->milestones->evaluate(), Badge::AdhkarMonth)->progress)->toBe(12);
});

it('counts istighfar and weekly muhasabahs', function () {
    $istighfar = keyed('istighfar', fn ($f) => $f->counter(100));
    DailyLog::factory()->for($istighfar, 'item')->create(['date' => '2026-12-25', 'count' => 10_000]);
    foreach (['2026-11-28', '2026-12-05', '2026-12-12', '2026-12-19'] as $week) {
        WeeklyMuhasabah::factory()->create(['week_start' => $week]);
    }

    $statuses = $this->milestones->evaluate();

    expect(statusOf($statuses, Badge::Istighfar10k)->isUnlocked())->toBeTrue()
        ->and(statusOf($statuses, Badge::Muhasabah4)->isUnlocked())->toBeTrue();
});

it('marks new badges as seen so their unlock plays only once', function () {
    Milestone::factory()->create(['key' => Badge::Tahajjud7]);

    $this->milestones->markSeen();

    expect(statusOf($this->milestones->evaluate(), Badge::Tahajjud7)->isNew)->toBeFalse();
});

it('does not count an empty muhasabah toward the badge', function () {
    foreach (['2026-11-28', '2026-12-05', '2026-12-12'] as $week) {
        WeeklyMuhasabah::factory()->create(['week_start' => $week]);
    }
    WeeklyMuhasabah::query()->create(['week_start' => '2026-12-19']);

    expect(statusOf($this->milestones->evaluate(), Badge::Muhasabah4)->progress)->toBe(3);
});
