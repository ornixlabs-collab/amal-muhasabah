<?php

namespace App\Services;

use App\Data\BadgeStatus;
use App\Enums\Badge;
use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Models\Milestone;
use App\Models\WeeklyMuhasabah;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;

/**
 * Measures each badge from the logs and records an unlock the first time
 * its target is reached. Unlocks are permanent.
 */
class MilestoneService
{
    public function __construct(private StreakService $streaks) {}

    /**
     * @return list<BadgeStatus> in badge order
     */
    public function evaluate(): array
    {
        $unlocked = Milestone::query()->get()->keyBy(fn (Milestone $milestone): string => $milestone->key->value);
        $items = AmalItem::query()->whereNotNull('key')->get()->keyBy('key');

        return array_map(function (Badge $badge) use ($unlocked, $items): BadgeStatus {
            $milestone = $unlocked->get($badge->value);
            $progress = min($badge->target(), $this->progress($badge, $items));

            if ($milestone === null && $progress >= $badge->target()) {
                $milestone = Milestone::query()->create(['key' => $badge, 'unlocked_on' => Date::today()->toDateString()]);
            }

            return new BadgeStatus(
                badge: $badge,
                progress: $milestone === null ? $progress : $badge->target(),
                target: $badge->target(),
                unlockedOn: $milestone?->unlocked_on,
                isNew: $milestone !== null && $milestone->seen_at === null,
            );
        }, Badge::cases());
    }

    public function markSeen(): void
    {
        Milestone::query()->whereNull('seen_at')->update(['seen_at' => Date::now()]);
    }

    /**
     * @param  Collection<string, AmalItem>  $items  keyed by default key
     */
    private function progress(Badge $badge, Collection $items): int
    {
        return match ($badge) {
            Badge::Fajr40 => $this->bestStreak($items->get('fajr')),
            Badge::Tahajjud7 => $this->bestStreak($items->get('tahajjud')),
            Badge::AdhkarMonth => $items->has('morning_adhkar') && $items->has('evening_adhkar')
                ? $this->streaks->longestJointRun(collect([$items->get('morning_adhkar'), $items->get('evening_adhkar')]))
                : 0,
            Badge::QuranKhatm => $this->totalCount($items->get('tilawah')),
            Badge::Istighfar10k => $this->totalCount($items->get('istighfar')),
            Badge::Muhasabah4 => WeeklyMuhasabah::query()->get()->filter(fn (WeeklyMuhasabah $entry): bool => $entry->isWritten())->count(),
        };
    }

    private function bestStreak(?AmalItem $item): int
    {
        return $item === null ? 0 : $this->streaks->forItem($item)->best;
    }

    private function totalCount(?AmalItem $item): int
    {
        return $item === null ? 0 : (int) DailyLog::query()->where('amal_item_id', $item->id)->sum('count');
    }
}
