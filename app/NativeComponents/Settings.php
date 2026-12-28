<?php

namespace App\NativeComponents;

use Amal\Device\Events\FilePicked;
use Amal\Device\Events\FileSaved;
use Amal\Device\Facades\Device as AmalDevice;
use Amal\Reminders\Facades\Reminders;
use Amal\Splash\Facades\Splash;
use App\Exceptions\BackupException;
use App\Models\Reminder;
use App\Services\BackupService;
use App\Services\PrayerTimeService;
use App\Services\ReminderPlanner;
use App\Services\ReminderScheduler;
use App\Services\ReportExporter;
use App\Support\AppLocale;
use App\Support\AppTour;
use App\Support\BanglaNumber;
use App\Support\Concerns\LoadsWithSkeleton;
use App\Support\Concerns\ShowsTour;
use App\Support\DarkTheme;
use App\Support\Prayer\PrayerLocation;
use App\Support\Preferences;
use App\Support\TabStyle;
use App\Support\TodayStyle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Attributes\On;
use Native\Mobile\Edge\Layouts\Builders\NavBarOptions;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Facades\System;

/**
 * Settings tab: prayer and reminder pages, appearance, sound and feel,
 * week start, backup and reports, starting over, and credits.
 */
#[Lazy]
class Settings extends NativeComponent
{
    use LoadsWithSkeleton;
    use ShowsTour;

    /** Folder the device plugin copies a picked file into; only those copies are deleted. */
    private const PICKED_DIRECTORY = 'picked';

    /** Feedback line under the backup card, already translated. */
    public string $dataMessage = '';

    public bool $dataMessageIsError = false;

    /** A picked backup waiting for the user to confirm the restore. */
    public string $restorePath = '';

    public string $restoreName = '';

    public bool $confirmingReset = false;

    /** The title sits in the page (partials.screen-title), as on every tab. */
    public function navigationOptions(): ?NavBarOptions
    {
        return NavBarOptions::make()->hidden();
    }

    protected function titleInPage(): bool
    {
        return true;
    }

    public function navTitle(): string
    {
        return __('app.titles.settings');
    }

    public function openPrayer(): void
    {
        $this->navigate('/prayer');
    }

    /**
     * Settings sections in the order the page draws them, each one scroll
     * item after the title (settings.blade.php).
     */
    private const SECTION_ORDER = ['prayer', 'alarm', 'language', 'feel', 'week', 'data', 'reset', 'about'];

    /**
     * @return array<string, int>
     */
    protected function tourSpotItems(): array
    {
        $items = [];
        foreach (self::SECTION_ORDER as $position => $section) {
            $items[$section] = $position + 1;
        }

        return $items;
    }

    public function openTour(): void
    {
        $this->replace(AppTour::start());
    }

    public function openAdhkar(): void
    {
        $this->navigate('/adhkar/now');
    }

    public function openReminders(): void
    {
        $this->navigate('/reminders');
    }

    /**
     * @param  int  $index  position in AppLocale::SUPPORTED
     */
    public function setLanguage(int $index): void
    {
        $locale = AppLocale::SUPPORTED[$index] ?? null;

        if ($locale !== null) {
            AppLocale::set($locale);
            // Notification texts are written in the chosen language.
            app(ReminderScheduler::class)->sync();
        }
    }

    /**
     * @param  int  $index  position in TodayStyle::SUPPORTED
     */
    public function setTodayStyle(int $index): void
    {
        $style = TodayStyle::SUPPORTED[$index] ?? null;

        if ($style !== null) {
            TodayStyle::set($style);
        }
    }

    /**
     * @param  int  $index  position in TabStyle::SUPPORTED
     */
    public function setTabStyle(int $index): void
    {
        $style = TabStyle::SUPPORTED[$index] ?? null;

        if ($style !== null) {
            TabStyle::set($style);
        }
    }

    /**
     * @param  int  $index  position in Preferences::THEMES
     */
    public function setTheme(int $index): void
    {
        $theme = Preferences::THEMES[$index] ?? null;

        if ($theme !== null) {
            Preferences::setTheme($theme);
            System::setAppearance($theme);
        }
    }

    /**
     * @param  int  $index  position in DarkTheme::SUPPORTED
     */
    public function setDarkTheme(int $index): void
    {
        $look = DarkTheme::SUPPORTED[$index] ?? null;

        if ($look !== null) {
            DarkTheme::set($look);
        }
    }

    /**
     * @param  int  $index  position in Preferences::ALARM_STYLES
     */
    public function setAlarmStyle(int $index): void
    {
        $style = Preferences::ALARM_STYLES[$index] ?? null;

        if ($style !== null) {
            Preferences::setAlarmStyle($style);
            // The alarm page reads its look from what was last synced.
            app(ReminderScheduler::class)->sync();
        }
    }

    /** Open the alarm page silently, as it will look when it rings. */
    public function previewAlarm(): void
    {
        Reminders::previewAlarm([
            'title' => __('alarm.heading'),
            'body' => __('reminders.texts.tahajjud_body'),
            ...app(ReminderPlanner::class)->alarmLines($this->now()),
        ], ReminderScheduler::alarmLabels());
    }

    public function setSound(bool $on): void
    {
        Preferences::setFlag('sound', $on);
    }

    public function setHaptics(bool $on): void
    {
        Preferences::setFlag('haptics', $on);
    }

    public function setReduceMotion(bool $on): void
    {
        Preferences::setFlag('reduce_motion', $on);
        Splash::keepStill($on);
    }

    /**
     * @param  int  $index  position in Preferences::WEEK_STARTS
     */
    public function setWeekStart(int $index): void
    {
        $day = Preferences::WEEK_STARTS[$index] ?? null;

        if ($day !== null) {
            Preferences::setWeekStart($day);
            app(ReminderScheduler::class)->sync();
        }
    }

    public function saveBackup(): void
    {
        $export = app(BackupService::class)->writeExport();
        $this->clearMessage();

        if (! AmalDevice::saveFile($export['path'], $export['name'])) {
            $this->showMessage(__('settings.backup.save_failed'), isError: true);
        }
    }

    #[On(FileSaved::class)]
    public function backupSaved(bool $saved = false): void
    {
        $saved
            ? $this->showMessage(__('settings.backup.saved'))
            : $this->showMessage(__('settings.backup.save_failed'), isError: true);
    }

    public function pickBackup(): void
    {
        $this->clearMessage();
        AmalDevice::pickFile();
    }

    #[On(FilePicked::class)]
    public function backupPicked(string $path = '', string $name = ''): void
    {
        if ($path === '') {
            $this->showMessage(__('settings.backup.errors.unreadable'), isError: true);

            return;
        }

        $this->restorePath = $path;
        $this->restoreName = $name;
    }

    public function confirmRestore(): void
    {
        if ($this->restorePath === '') {
            return;
        }

        try {
            $count = app(BackupService::class)->restoreFile($this->restorePath);
            $this->afterDataChange();
            $this->showMessage(__('settings.backup.restored', ['n' => BanglaNumber::digits($count)]));
        } catch (BackupException $exception) {
            $this->showMessage($exception->getMessage(), isError: true);
        } finally {
            $this->cancelRestore();
        }
    }

    public function cancelRestore(): void
    {
        if ($this->restorePath !== '' && basename(dirname($this->restorePath)) === self::PICKED_DIRECTORY) {
            @unlink($this->restorePath);
        }

        $this->restorePath = '';
        $this->restoreName = '';
    }

    public function shareWeek(): void
    {
        $this->shareReport(__('settings.reports.week'), 'week', app(ReportExporter::class)->week($this->now()));
    }

    public function shareMonth(): void
    {
        $this->shareReport(__('settings.reports.month'), 'month', app(ReportExporter::class)->month($this->now()));
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function shareReport(string $title, string $period, array $report): void
    {
        $this->clearMessage();

        if (! AmalDevice::sharePdf($title, "amal-{$period}-{$this->now()->format('Y-m-d')}.pdf", $report)) {
            $this->showMessage(__('settings.reports.failed'), isError: true);
        }
    }

    public function askReset(): void
    {
        $this->confirmingReset = true;
    }

    public function cancelReset(): void
    {
        $this->confirmingReset = false;
    }

    public function reset(): void
    {
        app(BackupService::class)->reset();
        $this->confirmingReset = false;
        $this->afterDataChange();
        $this->showMessage(__('settings.reset.done'));
        Log::info('User erased all data from Settings.');
    }

    protected function skeleton(): string
    {
        return 'list';
    }

    public function render(): View
    {
        return view('native.settings', [
            ...$this->tourCard('/settings'),
            ...$this->entrance(),
            'screenTitle' => $this->navTitle(),
            'current' => AppLocale::current(),
            'languages' => AppLocale::SUPPORTED,
            'tabStyle' => TabStyle::current(),
            'tabStyles' => TabStyle::SUPPORTED,
            'todayStyle' => TodayStyle::current(),
            'todayStyles' => TodayStyle::SUPPORTED,
            'theme' => Preferences::theme(),
            'alarmStyle' => Preferences::alarmStyle(),
            'alarmStyles' => Preferences::ALARM_STYLES,
            'themes' => Preferences::THEMES,
            'darkTheme' => DarkTheme::current(),
            'darkThemes' => array_map(fn (string $look): array => ['name' => $look, ...DarkTheme::swatch($look)], DarkTheme::SUPPORTED),
            'sound' => Preferences::flag('sound'),
            'haptics' => Preferences::flag('haptics'),
            'reduceMotion' => Preferences::flag('reduce_motion'),
            'weekStart' => Preferences::weekStart(),
            'weekStarts' => Preferences::WEEK_STARTS,
            'prayerSummary' => PrayerLocation::label().' · '.__('prayer.methods.'.PrayerTimeService::method()),
            'remindersSummary' => __('settings.reminders_on', ['n' => BanglaNumber::digits(Reminder::query()->where('enabled', true)->count())]),
            'version' => (string) config('nativephp.version'),
            'soundCredit' => (string) config('amal.celebration.sound_credit'),
        ]);
    }

    /**
     * A restore or reset changed everything below the screens: re-read the
     * preferences and re-plan the reminders.
     */
    private function afterDataChange(): void
    {
        AppLocale::apply();
        Preferences::apply();
        Splash::keepStill(Preferences::flag('reduce_motion'));
        System::setAppearance(Preferences::theme());
        app(ReminderScheduler::class)->sync();
    }

    private function showMessage(string $message, bool $isError = false): void
    {
        $this->dataMessage = $message;
        $this->dataMessageIsError = $isError;
    }

    private function clearMessage(): void
    {
        $this->showMessage('');
    }

    private function now(): CarbonImmutable
    {
        return CarbonImmutable::instance(Date::now());
    }
}
