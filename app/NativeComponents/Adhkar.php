<?php

namespace App\NativeComponents;

use App\Services\AdhkarProgress;
use App\Services\PrayerTimeService;
use App\Support\Adhkar as AdhkarText;
use App\Support\Haptic;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;
use Native\Mobile\Edge\Layouts\Builders\TabBarOptions;
use Native\Mobile\Edge\NativeComponent;

/**
 * The morning and evening adhkar lists, one swipeable page each. A dhikr
 * opens in AdhkarReader, so back returns here.
 */
class Adhkar extends NativeComponent
{
    /** morning, evening, or anything else to pick by the time of day. */
    public string $set = 'now';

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

        if ($set !== null) {
            $this->set = $set;
        }
    }

    /** A row tapped: its set's index times a hundred, plus its position. */
    public function openDhikr(int $code): void
    {
        $set = AdhkarText::SETS[intdiv($code, 100)] ?? null;
        $position = $code % 100;

        if ($set !== null && isset(AdhkarText::for($set)[$position])) {
            $this->set = $set;
            $this->navigate("/adhkar/{$set}/{$position}");
        }
    }

    public function restart(): void
    {
        app(AdhkarProgress::class)->save($this->set, $this->today(), []);
        Haptic::select();
    }

    public function render(): View
    {
        $sets = [];

        foreach (AdhkarText::SETS as $set) {
            $sets[$set] = app(AdhkarProgress::class)->summary($set, $this->today());
        }

        return view('native.adhkar', [
            'setIndex' => (int) array_search($this->set, AdhkarText::SETS, true),
            'sets' => $sets,
        ]);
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
}
