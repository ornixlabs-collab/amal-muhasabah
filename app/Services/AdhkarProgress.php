<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\CarbonInterface;

/**
 * How far the user got through a set of adhkar today. One settings row a
 * set, so yesterday's counts fall away by themselves on a new day.
 */
class AdhkarProgress
{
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

    private function key(string $set): string
    {
        return "adhkar.{$set}";
    }
}
