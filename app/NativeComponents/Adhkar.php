<?php

namespace App\NativeComponents;

use App\Models\AmalItem;
use App\Services\AdhkarProgress;
use App\Services\AmalLogger;
use App\Services\PrayerTimeService;
use App\Support\Adhkar as AdhkarText;
use App\Support\Haptic;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;
use Native\Mobile\Edge\Layouts\Builders\TabBarOptions;
use Native\Mobile\Edge\NativeComponent;

/**
 * The morning and evening adhkar: a list with a counter for each dhikr,
 * one dhikr at a time when opened. Finishing a set ticks its amal.
 */
class Adhkar extends NativeComponent
{
    /** morning, evening, or anything else to pick by the time of day. */
    public string $set = 'now';

    /** The open dhikr's position, or -1 for the list. */
    public int $open = -1;

    public function mount(): void
    {
        if (! AdhkarText::isSet($this->set)) {
            $this->set = $this->setForNow();
        }
    }

    public function navTitle(): string
    {
        return __('adhkar.title');
    }

    public function tabBarOptions(): ?TabBarOptions
    {
        return TabBarOptions::make()->hidden();
    }

    public function showSet(int $position): void
    {
        $set = AdhkarText::SETS[$position] ?? null;

        if ($set !== null && $set !== $this->set) {
            $this->set = $set;
            $this->open = -1;
        }
    }

    public function openDhikr(int $position): void
    {
        if (isset($this->items()[$position])) {
            $this->open = $position;
        }
    }

    public function closeDhikr(): void
    {
        $this->open = -1;
    }

    public function next(): void
    {
        $this->open = $this->open + 1 < count($this->items()) ? $this->open + 1 : -1;
    }

    /** One tap on the counter of the open dhikr. */
    public function count(): void
    {
        $dhikr = $this->items()[$this->open] ?? null;

        if ($dhikr === null) {
            return;
        }

        $counts = $this->counts();
        $current = $counts[$dhikr['key']] ?? 0;

        if ($current >= $dhikr['count']) {
            $this->next();

            return;
        }

        $counts[$dhikr['key']] = $current + 1;
        $this->progress()->save($this->set, $this->today(), $counts);

        if ($counts[$dhikr['key']] < $dhikr['count']) {
            Haptic::select();

            return;
        }

        $this->finishOne($counts);
    }

    public function resetOne(): void
    {
        $dhikr = $this->items()[$this->open] ?? null;

        if ($dhikr !== null) {
            $counts = $this->counts();
            unset($counts[$dhikr['key']]);
            $this->progress()->save($this->set, $this->today(), $counts);
        }
    }

    public function restart(): void
    {
        $this->progress()->save($this->set, $this->today(), []);
        $this->open = -1;
    }

    public function render(): View
    {
        $sets = [];

        foreach (AdhkarText::SETS as $set) {
            $items = AdhkarText::for($set);
            $counts = $this->progress()->counts($set, $this->today());
            $done = count(array_filter($items, fn (array $dhikr): bool => ($counts[$dhikr['key']] ?? 0) >= $dhikr['count']));
            $sets[$set] = ['items' => $items, 'counts' => $counts, 'done' => $done, 'finished' => $done === count($items)];
        }

        return view('native.adhkar', [
            'set' => $this->set,
            'setIndex' => (int) array_search($this->set, AdhkarText::SETS, true),
            'sets' => $sets,
            'current' => $sets[$this->set],
            'position' => $this->open,
            'reading' => isset($sets[$this->set]['items'][$this->open]),
        ]);
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function finishOne(array $counts): void
    {
        $items = $this->items();
        $remaining = array_filter(array_keys($items), fn (int $i): bool => ($counts[$items[$i]['key']] ?? 0) < $items[$i]['count']);

        if ($remaining === []) {
            $this->open = -1;
            $this->tickAmal();
            Haptic::celebrate();

            return;
        }

        Haptic::success();
        $after = array_values(array_filter($remaining, fn (int $i): bool => $i > $this->open));
        $this->open = $after[0] ?? reset($remaining);
    }

    private function tickAmal(): void
    {
        $item = AmalItem::query()->where('key', "{$this->set}_adhkar")->where('is_active', true)->first();

        if ($item !== null) {
            app(AmalLogger::class)->complete($item, $this->today());
        }
    }

    /**
     * @return list<array{key: string, count: int, arabic: string}>
     */
    private function items(): array
    {
        return AdhkarText::for($this->set);
    }

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        return $this->progress()->counts($this->set, $this->today());
    }

    private function setForNow(): string
    {
        $now = CarbonImmutable::instance(Date::now());
        $day = app(PrayerTimeService::class)->forDate($now);

        return $now->gte($day->at('fajr')) && $now->lt($day->at('asr')) ? AdhkarText::MORNING : AdhkarText::EVENING;
    }

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::instance(Date::today());
    }

    private function progress(): AdhkarProgress
    {
        return app(AdhkarProgress::class);
    }
}
