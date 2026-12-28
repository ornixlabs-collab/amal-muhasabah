<?php

namespace App\NativeComponents;

use Amal\Reminders\Facades\Reminders;
use App\Services\ReminderPlanner;
use App\Services\ReminderScheduler;
use App\Support\Concerns\LoadsWithSkeleton;
use App\Support\Preferences;
use App\Support\TabStyle;
use App\Support\TodayStyle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\Layouts\Builders\TabBarOptions;
use Native\Mobile\Edge\NativeComponent;

/**
 * A settings choice that is easier to make with a picture: the Today page's
 * look, the bottom bar, or the Tahajjud alarm page. Each option is a card
 * with a preview, its name and what it does; the chosen one is framed.
 */
#[Lazy]
class SettingsChoice extends NativeComponent
{
    use LoadsWithSkeleton;

    public const CHOICES = ['today', 'tab', 'alarm'];

    /** Icon in each option's preview band, by choice and option. */
    private const ICONS = [
        'today' => ['arc' => 'sun-moon', 'timeline' => 'list-checks', 'star' => 'star'],
        'alarm' => ['mihrab' => 'mosque', 'night' => 'moon-star', 'pulse' => 'fingerprint'],
    ];

    /** today, tab or alarm, from the route. */
    public string $choice = 'today';

    public function mount(): void
    {
        if (! in_array($this->choice, self::CHOICES, true)) {
            $this->choice = self::CHOICES[0];
        }
    }

    public function navTitle(): string
    {
        return match ($this->choice) {
            'tab' => __('app.settings.tab_style'),
            'alarm' => __('settings.alarm_row'),
            default => __('app.settings.today_style'),
        };
    }

    public function tabBarOptions(): ?TabBarOptions
    {
        return TabBarOptions::make()->hidden();
    }

    public function choose(int $index): void
    {
        $option = $this->options()[$index] ?? null;

        if ($option === null) {
            return;
        }

        match ($this->choice) {
            'tab' => TabStyle::set($option),
            'alarm' => $this->setAlarmStyle($option),
            default => TodayStyle::set($option),
        };
    }

    /** Open the alarm page silently, as it will look when it rings. */
    public function previewAlarm(): void
    {
        Reminders::previewAlarm([
            'title' => __('alarm.heading'),
            'body' => __('reminders.texts.tahajjud_body'),
            ...app(ReminderPlanner::class)->alarmLines(CarbonImmutable::instance(Date::now())),
        ], ReminderScheduler::alarmLabels());
    }

    protected function skeleton(): string
    {
        return 'list';
    }

    public function render(): View
    {
        $current = $this->current();

        return view('native.settings-choice', [
            ...$this->entrance(),
            'choice' => $this->choice,
            'lead' => match ($this->choice) {
                'tab' => __('app.settings.tab_style_hint'),
                'alarm' => __('alarm.hint'),
                default => __('settings.today_style_lead'),
            },
            'options' => array_map(fn (string $option): array => [
                'name' => $option,
                'label' => $this->label($option),
                'hint' => $this->hint($option),
                'icon' => self::ICONS[$this->choice][$option] ?? null,
                'selected' => $option === $current,
            ], $this->options()),
        ]);
    }

    private function setAlarmStyle(string $style): void
    {
        Preferences::setAlarmStyle($style);
        // The alarm page reads its look from what was last synced.
        app(ReminderScheduler::class)->sync();
    }

    /**
     * @return list<string>
     */
    private function options(): array
    {
        return match ($this->choice) {
            'tab' => TabStyle::SUPPORTED,
            'alarm' => Preferences::ALARM_STYLES,
            default => TodayStyle::SUPPORTED,
        };
    }

    private function current(): string
    {
        return match ($this->choice) {
            'tab' => TabStyle::current(),
            'alarm' => Preferences::alarmStyle(),
            default => TodayStyle::current(),
        };
    }

    private function label(string $option): string
    {
        return match ($this->choice) {
            'tab' => __("app.tab_styles.$option"),
            'alarm' => __("alarm.styles.$option"),
            default => __("app.today_styles.$option"),
        };
    }

    private function hint(string $option): string
    {
        return match ($this->choice) {
            'tab' => __("app.tab_style_hints.$option"),
            'alarm' => __("alarm.style_hints.$option"),
            default => __("app.today_style_hints.$option"),
        };
    }
}
