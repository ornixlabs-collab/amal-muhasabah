<?php

namespace App\Services;

use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Models\Setting;
use App\Support\Adhkar;
use Carbon\CarbonInterface;

/**
 * How far the user got through a set of adhkar today. One settings row a
 * set, so yesterday's counts fall away by themselves on a new day.
 */
class AdhkarProgress
{
    public function __construct(private AmalLogger $logger) {}

    /**
     * @return array<string, int>
     */
    public function counts(string $set, CarbonInterface $date): array
    {
        $stored = Setting::get($this->key($set));

        if (! is_array($stored) || ($stored['date'] ?? null) !== $date->toDateString()) {
            return [];
        }

        return array_map('intval', (array) ($stored['counts'] ?? []));
    }

    /**
     * @param  array<string, int>  $counts
     */
    public function save(string $set, CarbonInterface $date, array $counts): void
    {
        Setting::put($this->key($set), ['date' => $date->toDateString(), 'counts' => $counts]);
    }

    /**
     * @return array{items: list<array{key: string, count: int, arabic: string}>, counts: array<string, int>, done: int, finished: bool}
     */
    public function summary(string $set, CarbonInterface $date): array
    {
        $items = Adhkar::for($set);
        $counts = $this->counts($set, $date);
        $done = count(array_filter($items, fn (array $dhikr): bool => ($counts[$dhikr['key']] ?? 0) >= $dhikr['count']));

        return ['items' => $items, 'counts' => $counts, 'done' => $done, 'finished' => $done === count($items)];
    }

    /**
     * One count on a dhikr. Returns where to go next: the same position
     * while it is short of its count, the next unfinished one once it is
     * reached, or null when the whole set is done (its amal is ticked).
     */
    public function tap(string $set, int $position, CarbonInterface $date): ?int
    {
        $items = Adhkar::for($set);
        $dhikr = $items[$position] ?? null;

        if ($dhikr === null) {
            return null;
        }

        $counts = $this->counts($set, $date);
        $current = $counts[$dhikr['key']] ?? 0;

        if ($dhikr['count'] === 1 && $current >= 1) {
            $this->resetOne($set, $position, $date);

            return $position;
        }

        if ($current < $dhikr['count']) {
            $counts[$dhikr['key']] = $current + 1;
            $this->save($set, $date, $counts);

            if ($counts[$dhikr['key']] < $dhikr['count']) {
                return $position;
            }
        }

        $remaining = array_values(array_filter(
            array_keys($items),
            fn (int $i): bool => ($counts[$items[$i]['key']] ?? 0) < $items[$i]['count'],
        ));

        if ($remaining === []) {
            $this->tickAmal($set, $date);

            return null;
        }

        $after = array_values(array_filter($remaining, fn (int $i): bool => $i > $position));

        return $after[0] ?? $remaining[0];
    }

    public function resetOne(string $set, int $position, CarbonInterface $date): void
    {
        $dhikr = Adhkar::for($set)[$position] ?? null;

        if ($dhikr !== null) {
            $counts = $this->counts($set, $date);
            unset($counts[$dhikr['key']]);
            $this->save($set, $date, $counts);
            $this->untickAmal($set, $date);
        }
    }

    /** A set that is no longer complete takes its amal tick back. */
    private function untickAmal(string $set, CarbonInterface $date): void
    {
        $item = AmalItem::query()->where('key', "{$set}_adhkar")->where('is_active', true)->first();

        $wasDone = $item !== null && DailyLog::query()->where('amal_item_id', $item->id)->whereDate('date', $date)->where('done', true)->exists();

        if ($wasDone) {
            $this->logger->reset($item, $date);
        }
    }

    private function tickAmal(string $set, CarbonInterface $date): void
    {
        $item = AmalItem::query()->where('key', "{$set}_adhkar")->where('is_active', true)->first();

        if ($item !== null) {
            $this->logger->complete($item, $date);
        }
    }

    private function key(string $set): string
    {
        return "adhkar.{$set}";
    }
}
