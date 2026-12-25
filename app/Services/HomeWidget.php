<?php

namespace App\Services;

use Amal\TodayArt\Facades\HomeWidgets;
use App\Data\ChecklistEntry;
use App\Data\ChecklistGroup;
use App\Enums\AmalCategory;
use App\Support\BanglaNumber;
use App\Support\DateText;
use App\Support\Prayer\PrayerDay;
use App\Support\Prayer\PrayerLocation;
use App\Support\Prayer\ProhibitedWindow;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * What the home-screen widgets show: today and tomorrow, each with its five
 * prayers, Hijri date and amal count. The phone picks the day and the next
 * prayer itself, so the widgets stay right overnight without the app.
 */
class HomeWidget
{
    public function __construct(
        private PrayerTimeService $prayers,
        private HijriCalendar $hijri,
        private ChecklistService $checklist,
        private Scoring $scoring,
        private ProhibitedTimeService $prohibited,
        private JumuahService $jumuah,
    ) {}

    /** Send fresh data to the widgets; never lets a screen fail. */
    public function push(?CarbonImmutable $now = null): void
    {
        try {
            HomeWidgets::update($this->payload($now ?? CarbonImmutable::instance(Date::now())));
        } catch (Throwable $exception) {
            Log::warning('Could not update the home-screen widgets.', ['error' => $exception->getMessage()]);
        }
    }

    /**
     * @return array{location: string, left: string, amal: string, hours: string, minutes: string, sunrise: string, sunset: string, periods: object, minute_suffix: string, days: list<array<string, mixed>>}
     */
    public function payload(CarbonImmutable $now): array
    {
        $today = $now->startOfDay();

        return [
            'location' => PrayerLocation::label(),
            'left' => __('widget.left'),
            'amal' => __('widget.amal'),
            'hours' => __('widget.hours'),
            'minutes' => __('widget.minutes'),
            'sunrise' => __('widget.sunrise'),
            'sunset' => __('widget.sunset'),
            // The widget writes its own clock each minute: "রাত ১২:০৮ মিনিট".
            'periods' => (object) DateText::periods(),
            'minute_suffix' => DateText::minuteSuffix(),
            'days' => [$this->day($today), $this->day($today->addDay())],
        ];
    }

    /**
     * @return array{date: string, hijri: string, done: int, total: int, sunrise: array{time: string, at: int}, sunset: array{time: string, at: int}, prayers: list<array{key: string, name: string, time: string, at: int, done: bool}>, prohibited: list<array{kind: string, label: string, start: int, end: int}>, jumuah: ?array<string, mixed>}
     */
    private function day(CarbonImmutable $date): array
    {
        $times = $this->prayers->forDate($date);
        $groups = $this->checklist->forDate($date);
        $progress = $this->scoring->forGroups($groups);
        $fard = collect($groups)->first(fn (ChecklistGroup $group): bool => $group->category === AmalCategory::FardSalah);
        $done = collect($fard?->entries)
            ->filter(fn (ChecklistEntry $entry): bool => $entry->isDone)
            ->map(fn (ChecklistEntry $entry): string => (string) $entry->item->key)
            ->all();

        return [
            'date' => $date->toDateString(),
            'hijri' => $this->hijri->forDate($date)->short(),
            'done' => $progress->done,
            'total' => $progress->total,
            'sunrise' => $this->moment($times->at('sunrise')),
            // Maghrib begins at sunset.
            'sunset' => $this->moment($times->at('maghrib')),
            'prayers' => array_map(fn (string $name): array => [
                'key' => $this->jumuah->prayerName($name, $date),
                'name' => __('prayer.names.'.$this->jumuah->prayerName($name, $date)),
                'time' => DateText::time($times->at($name)),
                'at' => $times->at($name)->getTimestampMs(),
                'done' => in_array($name, $done, true),
            ], PrayerDay::PRAYERS),
            // The widget shows the open window in place of the countdown.
            'prohibited' => array_map(fn (ProhibitedWindow $window): array => [
                'kind' => $window->kind,
                'label' => $window->title().' · '.__('prayer.prohibited.until', ['time' => DateText::time($window->end)]),
                'start' => $window->start->getTimestampMs(),
                'end' => $window->end->getTimestampMs(),
            ], $this->prohibited->windows($date)),
            'jumuah' => $this->jumuahDay($date, $groups),
        ];
    }

    /**
     * What Jumu'ah adds: its name for the header, the sunnah count, when the
     * look lasts (Thursday's Maghrib to Friday's) and the parts with their
     * badge words. Thursday carries the night of Jumu'ah; null on other days.
     *
     * @param  list<ChecklistGroup>  $groups
     * @return ?array{day: string, sunnah: string, start: int, end: int, parts: list<array{label: string, start: int, end: int}>}
     */
    private function jumuahDay(CarbonImmutable $date, array $groups): ?array
    {
        $window = $this->jumuah->window($date);

        if ($window === null) {
            return null;
        }

        $ms = fn (array $part): array => [
            'label' => $part['label'],
            'start' => $part['start']->getTimestampMs(),
            'end' => $part['end']->getTimestampMs(),
        ];

        if ($date->isThursday()) {
            return [
                'day' => __('prayer.jumuah.night'),
                'sunnah' => '',
                'start' => $window['start']->getTimestampMs(),
                'end' => $window['end']->getTimestampMs(),
                'parts' => [$ms(['label' => __('prayer.jumuah.kahf'), 'start' => $window['start'], 'end' => $date->addDay()->startOfDay()])],
            ];
        }

        $sunnah = collect($groups)->first(fn (ChecklistGroup $group): bool => $group->category === AmalCategory::Jumuah);
        $entries = collect($sunnah?->entries);

        return [
            'day' => __('prayer.jumuah.day'),
            'sunnah' => $entries->isEmpty() ? '' : BanglaNumber::digits(__('prayer.jumuah.sunnah', [
                'done' => $entries->filter(fn (ChecklistEntry $entry): bool => $entry->isDone)->count(),
                'total' => $entries->count(),
            ])),
            'start' => $window['start']->getTimestampMs(),
            'end' => $window['end']->getTimestampMs(),
            'parts' => array_map($ms, $this->jumuah->parts($date)),
        ];
    }

    /**
     * @return array{time: string, at: int}
     */
    private function moment(CarbonImmutable $at): array
    {
        return ['time' => DateText::time($at), 'at' => $at->getTimestampMs()];
    }
}
