<?php

namespace App\NativeComponents;

use App\Models\Setting;
use App\Services\HijriCalendar;
use App\Services\JumuahService;
use App\Services\PrayerTimeService;
use App\Services\ReminderScheduler;
use App\Support\Concerns\ChoosesPrayerLocation;
use App\Support\Concerns\LoadsWithSkeleton;
use App\Support\Prayer\PrayerDay;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\Layouts\Builders\TabBarOptions;
use Native\Mobile\Edge\NativeComponent;

/**
 * Where and how prayer times are calculated: district or GPS, method,
 * Asr school, and the Hijri ±day adjustment. Every change re-plans the
 * reminders, since their times move with it.
 */
#[Lazy]
class PrayerSettings extends NativeComponent
{
    use ChoosesPrayerLocation;
    use LoadsWithSkeleton;

    /** '' | waiting | failed | saved */
    public function navTitle(): string
    {
        return __('prayer.settings_title');
    }

    public function tabBarOptions(): ?TabBarOptions
    {
        return TabBarOptions::make()->hidden();
    }

    public function setMethod(string $label): void
    {
        foreach (PrayerTimeService::METHODS as $method) {
            if (__("prayer.methods.{$method}") === $label) {
                Setting::put('prayer_method', $method);
                $this->replan();

                return;
            }
        }
    }

    public function setSchool(int $index): void
    {
        $school = PrayerTimeService::SCHOOLS[$index] ?? null;

        if ($school !== null) {
            Setting::put('prayer_school', $school);
            $this->replan();
        }
    }

    public function setJumuahMode(bool $on): void
    {
        app(JumuahService::class)->setOn($on);
        $this->replan();
    }

    public function setJumuahPrays(bool $on): void
    {
        app(JumuahService::class)->setPrays($on);
        $this->replan();
    }

    public function adjustHijri(int $delta): void
    {
        $value = max(-HijriCalendar::MAX_ADJUSTMENT, min(HijriCalendar::MAX_ADJUSTMENT, HijriCalendar::adjustment() + $delta));
        Setting::put('hijri_adjust', $value);
        $this->replan();
    }

    protected function skeleton(): string
    {
        return 'list';
    }

    public function render(): View
    {
        $now = CarbonImmutable::instance(Date::now());
        $day = app(PrayerTimeService::class)->forDate($now);

        return view('native.prayer-settings', [
            ...$this->entrance(),
            ...$this->locationPicker(),
            'methodOptions' => array_map(fn (string $method): string => __("prayer.methods.{$method}"), PrayerTimeService::METHODS),
            'methodLabel' => __('prayer.methods.'.PrayerTimeService::method()),
            'schools' => PrayerTimeService::SCHOOLS,
            'school' => PrayerTimeService::school(),
            'hijriAdjust' => HijriCalendar::adjustment(),
            'hijriToday' => app(HijriCalendar::class)->forDate($now)->label(),
            'times' => array_combine(PrayerDay::PRAYERS, array_map(fn (string $name): CarbonImmutable => $day->at($name), PrayerDay::PRAYERS)),
            'sunrise' => $day->at('sunrise'),
            'jumuahMode' => app(JumuahService::class)->isOn(),
            'jumuahPrays' => app(JumuahService::class)->prays(),
        ]);
    }

    private function replan(): void
    {
        app(ReminderScheduler::class)->sync();
    }
}
