<?php

namespace App\Services;

use App\Data\PlannedReminder;
use App\Enums\ReminderKind;
use App\Models\AmalItem;
use App\Models\Reminder;
use App\Support\BanglaNumber;
use App\Support\DateText;
use App\Support\JournalWeek;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Works out every notification and alarm for the next few days from the
 * enabled reminders, prayer times and the Hijri calendar. Nothing runs in
 * PHP when they fire, so the whole window is handed to the phone at once
 * and re-planned whenever the app opens or a choice changes.
 */
class ReminderPlanner
{
    public const DAYS = 7;

    /** @var array<string, ?int> */
    private array $amalIds = [];

    public function __construct(
        private PrayerTimeService $prayers,
        private HijriCalendar $hijri,
        private Scoring $scoring,
        private JumuahService $jumuah,
    ) {}

    /**
     * @return list<PlannedReminder>
     */
    public function plan(CarbonImmutable $now, int $days = self::DAYS): array
    {
        $reminders = Reminder::query()->with('amalItem')->where('enabled', true)->orderBy('sort_order')->get();
        $planned = [];

        for ($offset = 0; $offset < $days; $offset++) {
            $day = $now->startOfDay()->addDays($offset);

            foreach ($reminders as $reminder) {
                $item = $this->forDay($reminder, $day, $now);

                if ($item !== null && $item->at->greaterThan($now)) {
                    $planned[] = $item;
                }
            }
        }

        usort($planned, fn (PlannedReminder $a, PlannedReminder $b): int => $a->at <=> $b->at);

        return $planned;
    }

    private function forDay(Reminder $reminder, CarbonImmutable $day, CarbonImmutable $now): ?PlannedReminder
    {
        return match ($reminder->kind) {
            ReminderKind::Prayer => $this->prayer($reminder, $day),
            ReminderKind::Tahajjud => $this->tahajjud($reminder, $day),
            ReminderKind::MorningAdhkar => $this->afterPrayer($reminder, $day, 'fajr'),
            ReminderKind::EveningAdhkar => $this->afterPrayer($reminder, $day, 'asr'),
            ReminderKind::Bedtime => $this->simple($reminder, $this->at($reminder, $day), '/'),
            ReminderKind::NightlyMuhasabah => $this->nightlyMuhasabah($reminder, $day, $now),
            ReminderKind::WeeklyMuhasabah => $this->weeklyMuhasabah($reminder, $day),
            ReminderKind::SunnahFast => $this->sunnahFast($reminder, $day),
            ReminderKind::WhiteDays => $this->whiteDays($reminder, $day),
            ReminderKind::JumuahKahf, ReminderKind::JumuahLeave, ReminderKind::JumuahDua => $this->jumuahReminder($reminder, $day),
            ReminderKind::Custom => $this->custom($reminder, $day),
        };
    }

    private function prayer(Reminder $reminder, CarbonImmutable $day): PlannedReminder
    {
        $name = (string) $reminder->prayer();
        $time = $this->prayers->forDate($day)->at($name);
        $prayer = __("prayer.names.{$name}");
        $lines = $this->azanLines($name, $day);

        return new PlannedReminder(
            id: $this->id($reminder, $day),
            at: $time->subMinutes($reminder->offset_minutes),
            channel: $reminder->kind->channel(),
            title: $reminder->offset_minutes > 0
                ? __('reminders.texts.prayer_soon', ['name' => $prayer, 'minutes' => BanglaNumber::digits($reminder->offset_minutes)])
                : __('reminders.texts.prayer_now', ['name' => __("prayer.names_of.{$name}")]),
            body: __('reminders.texts.prayer_body', ['name' => $prayer, 'time' => DateText::time($time)]),
            route: '/',
            amalItemId: $this->amalId($name),
            detail: $lines['detail'],
            note: $lines['note'],
            adhan: $reminder->offset_minutes === 0 ? $name : null,
        );
    }

    /**
     * The azan page's date line and the prayer time under its name.
     *
     * @return array{detail: string, note: string}
     */
    public function azanLines(string $prayer, CarbonImmutable $day): array
    {
        $time = $this->prayers->forDate($day)->at($prayer);

        return [
            'detail' => $this->dateLine($time),
            'note' => DateText::time($time),
        ];
    }

    private function dateLine(CarbonImmutable $at): string
    {
        return DateText::long($at).' · '.$this->hijri->forDate($at)->label();
    }

    /**
     * Auto: the last third of the night that follows $day. Fixed: $day at
     * the chosen time, so the alarm rings the next time that clock time
     * comes (later today if it is still ahead).
     */
    private function tahajjud(Reminder $reminder, CarbonImmutable $day): PlannedReminder
    {
        [$hour, $minute] = $reminder->clock();
        $at = $reminder->usesLastThird()
            ? $this->prayers->forDate($day)->lastThird
            : $day->setTime($hour, $minute);
        $lines = $this->alarmLines($at);

        return new PlannedReminder(
            id: $this->id($reminder, $day),
            at: $at,
            channel: $reminder->kind->channel(),
            title: __('reminders.texts.tahajjud_title'),
            body: __('reminders.texts.tahajjud_body'),
            route: '/',
            amalItemId: $this->amalId('tahajjud'),
            detail: $lines['detail'],
            note: $lines['note'],
        );
    }

    /**
     * The alarm page's lines under the clock: the date with its Hijri date,
     * and that morning's Fajr time.
     *
     * @return array{detail: string, note: string}
     */
    public function alarmLines(CarbonImmutable $at): array
    {
        return [
            'detail' => $this->dateLine($at),
            'note' => __('alarm.fajr', ['time' => DateText::time($this->prayers->forDate($at)->at('fajr'))]),
        ];
    }

    private function afterPrayer(Reminder $reminder, CarbonImmutable $day, string $prayer): PlannedReminder
    {
        return $this->simple($reminder, $this->prayers->forDate($day)->at($prayer)->addMinutes($reminder->offset_minutes), '/');
    }

    private function nightlyMuhasabah(Reminder $reminder, CarbonImmutable $day, CarbonImmutable $now): ?PlannedReminder
    {
        if ($day->isSameDay($now) && $this->scoring->forDate($day)->isComplete()) {
            return null;
        }

        return $this->simple($reminder, $this->at($reminder, $day), '/');
    }

    /** On the last day of the journal week (Friday by default). */
    private function weeklyMuhasabah(Reminder $reminder, CarbonImmutable $day): ?PlannedReminder
    {
        if (! JournalWeek::endOf($day)->isSameDay($day)) {
            return null;
        }

        return $this->simple($reminder, $this->at($reminder, $day), '/week/'.JournalWeek::startOf($day)->toDateString().'/muhasabah');
    }

    /** The evening before Monday and Thursday. */
    private function sunnahFast(Reminder $reminder, CarbonImmutable $day): ?PlannedReminder
    {
        $tomorrow = $day->addDay();

        if (! in_array($tomorrow->dayOfWeek, [CarbonInterface::MONDAY, CarbonInterface::THURSDAY], true)) {
            return null;
        }

        return new PlannedReminder(
            id: $this->id($reminder, $day),
            at: $this->at($reminder, $day),
            channel: $reminder->kind->channel(),
            title: __('reminders.texts.sunnah_fast_title'),
            body: __('reminders.texts.sunnah_fast_body', ['day' => DateText::weekday($tomorrow)]),
            route: '/',
        );
    }

    /** The evening before each of the white days (13–15 of the Hijri month). */
    private function whiteDays(Reminder $reminder, CarbonImmutable $day): ?PlannedReminder
    {
        $tomorrow = $this->hijri->forDate($day->addDay());

        if (! $tomorrow->isWhiteDay()) {
            return null;
        }

        return new PlannedReminder(
            id: $this->id($reminder, $day),
            at: $this->at($reminder, $day),
            channel: $reminder->kind->channel(),
            title: __('reminders.texts.white_days_title'),
            body: __('reminders.texts.white_days_body', ['date' => $tomorrow->label()]),
            route: '/',
        );
    }

    /**
     * Fridays with Jumuah mode on: Al-Kahf at its clock time, leaving for
     * the masjid before Jumuah (only for those who pray it), and the hour of
     * acceptance before Maghrib.
     */
    private function jumuahReminder(Reminder $reminder, CarbonImmutable $day): ?PlannedReminder
    {
        if (! $this->jumuah->isJumuah($day)) {
            return null;
        }

        $times = $this->prayers->forDate($day);

        return match ($reminder->kind) {
            ReminderKind::JumuahKahf => $this->simple($reminder, $this->at($reminder, $day), '/'),
            ReminderKind::JumuahLeave => $this->jumuah->prays()
                ? $this->withBody($this->simple($reminder, $times->at('dhuhr')->subMinutes($reminder->offset_minutes), '/'), __('reminders.texts.jumuah_leave_body', [
                    'time' => DateText::time($times->at('dhuhr')),
                ]))
                : null,
            default => $this->simple($reminder, $times->at('maghrib')->subMinutes($reminder->offset_minutes), '/'),
        };
    }

    private function withBody(PlannedReminder $planned, string $body): PlannedReminder
    {
        return new PlannedReminder(
            id: $planned->id,
            at: $planned->at,
            channel: $planned->channel,
            title: $planned->title,
            body: $body,
            route: $planned->route,
            amalItemId: $planned->amalItemId,
        );
    }

    private function custom(Reminder $reminder, CarbonImmutable $day): ?PlannedReminder
    {
        $item = $reminder->amalItem;

        if ($item === null || ! $item->is_active || ! $item->isScheduledOn($day)) {
            return null;
        }

        return new PlannedReminder(
            id: $this->id($reminder, $day),
            at: $this->at($reminder, $day),
            channel: $reminder->kind->channel(),
            title: $item->name,
            body: __('reminders.texts.custom_body'),
            route: '/',
            amalItemId: $item->id,
        );
    }

    private function simple(Reminder $reminder, CarbonImmutable $at, string $route): PlannedReminder
    {
        $key = $reminder->kind->value;
        $amalKey = $reminder->kind->amalKey();

        return new PlannedReminder(
            id: $this->id($reminder, $at),
            at: $at,
            channel: $reminder->kind->channel(),
            title: __("reminders.texts.{$key}_title"),
            body: __("reminders.texts.{$key}_body"),
            route: $route,
            amalItemId: $amalKey !== null ? $this->amalId($amalKey) : null,
        );
    }

    private function at(Reminder $reminder, CarbonImmutable $day): CarbonImmutable
    {
        [$hour, $minute] = $reminder->clock();

        return $day->setTime($hour, $minute);
    }

    private function id(Reminder $reminder, CarbonImmutable $day): string
    {
        return $reminder->key.'@'.$day->toDateString();
    }

    private function amalId(string $key): ?int
    {
        if (! array_key_exists($key, $this->amalIds)) {
            $this->amalIds[$key] = AmalItem::query()->where('key', $key)->where('is_active', true)->value('id');
        }

        return $this->amalIds[$key];
    }

    /**
     * @return Collection<int, Reminder>
     */
    public static function ordered(): Collection
    {
        return Reminder::query()->with('amalItem')->orderBy('sort_order')->orderBy('id')->get();
    }
}
