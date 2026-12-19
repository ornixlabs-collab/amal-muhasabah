<?php

namespace App\Services;

use Amal\Reminders\Facades\Reminders;
use App\Data\PlannedReminder;
use App\Support\BanglaNumber;
use App\Support\Preferences;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Hands the planned week of reminders to the phone. Called when the app
 * opens or comes back, after any reminder or prayer setting changes, and
 * when today's checklist completes or reopens (the nightly muhasabah
 * reminder only rings while amal are left).
 */
class ReminderScheduler
{
    public function __construct(private ReminderPlanner $planner) {}

    public function sync(?CarbonImmutable $now = null): int
    {
        try {
            $planned = $this->planner->plan($now ?? CarbonImmutable::instance(Date::now()));

            Reminders::sync(array_map(fn (PlannedReminder $item): array => $item->toArray(), $planned), self::labels());
            // Times, location or language may have changed: the widgets follow.
            app(HomeWidget::class)->push();

            return count($planned);
        } catch (Throwable $exception) {
            // Reminders must never break a screen; the next sync tries again.
            Log::warning('Could not sync reminders.', ['error' => $exception->getMessage()]);

            return 0;
        }
    }

    /**
     * @return array{done: string, snooze: string, dismiss: string, channels: array<string, string>, alarm: array<string, mixed>, azan: array<string, mixed>, adhan: bool}
     */
    public static function labels(): array
    {
        return [
            'done' => __('reminders.actions.done'),
            'snooze' => __('reminders.actions.snooze'),
            'dismiss' => __('reminders.actions.dismiss'),
            'channels' => __('reminders.channels'),
            'alarm' => self::alarmLabels(),
            'azan' => self::azanLabels(),
            // Prayer-time notifications call the adhan instead of the usual tone.
            'adhan' => Preferences::flag('adhan'),
        ];
    }

    /**
     * What the azan page shows: its buttons, each prayer's name, line and
     * hadith, and the dua after the azan.
     *
     * @return array<string, mixed>
     */
    public static function azanLabels(): array
    {
        return [
            'stop' => __('azan.stop'),
            'later' => __('azan.later'),
            'ended' => __('azan.ended'),
            'prayed' => __('azan.prayed'),
            'close' => __('azan.close'),
            'dua' => __('azan.dua'),
            'prayers' => collect(__('azan.prayers'))
                ->map(fn (array $texts, string $prayer): array => ['name' => __("prayer.names.{$prayer}"), ...$texts])
                ->all(),
        ];
    }

    /**
     * What the Tahajjud alarm page shows besides the reminder itself: its
     * look, its buttons, the verses and hadiths it cycles through, and the
     * digits to write the clock in.
     *
     * @return array<string, mixed>
     */
    public static function alarmLabels(): array
    {
        return [
            'style' => Preferences::alarmStyle(),
            'heading' => __('alarm.heading'),
            'stop' => __('alarm.stop'),
            'slide' => __('alarm.slide'),
            'hold' => __('alarm.hold'),
            'hold_hint' => __('alarm.hold_hint'),
            'snooze' => __('alarm.snooze'),
            'preview_close' => __('alarm.preview_close'),
            'digits' => BanglaNumber::digits('0123456789'),
            'quotes' => __('alarm.quotes'),
        ];
    }
}
