<?php

namespace App\NativeComponents;

use Amal\Device\Facades\Device as AmalDevice;
use Amal\Splash\Facades\Splash;
use App\Data\ChecklistEntry;
use App\Data\ChecklistGroup;
use App\Enums\AmalCategory;
use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Services\AmalLogger;
use App\Services\ChecklistService;
use App\Services\DayText;
use App\Services\DayTimeline;
use App\Services\HijriCalendar;
use App\Services\HomeWidget;
use App\Services\JumuahService;
use App\Services\PrayerTimeService;
use App\Services\ProhibitedTimeService;
use App\Services\ReminderInbox;
use App\Services\ReminderScheduler;
use App\Services\Scoring;
use App\Support\AppTimezone;
use App\Support\AppTour;
use App\Support\BanglaNumber;
use App\Support\Concerns\ConfirmsSave;
use App\Support\Concerns\LoadsWithSkeleton;
use App\Support\Concerns\ShowsTour;
use App\Support\DateText;
use App\Support\Haptic;
use App\Support\Onboarding;
use App\Support\Prayer\PrayerDay;
use App\Support\Prayer\PrayerLocation;
use App\Support\Prayer\SkyArc;
use App\Support\Preferences;
use App\Support\TodayStyle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;
use InvalidArgumentException;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Attributes\On;
use Native\Mobile\Edge\Layouts\Builders\NavBarOptions;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Events\App\AppForegrounded;
use Native\Mobile\Facades\Device;
use Native\Mobile\Facades\System;
use NativePHP\MediaPlayer\Facades\MediaPlayer;

/**
 * Home tab: the day's checklist in the look chosen in Settings (TodayStyle),
 * with prayer times, progress and quick tasbih. Swipe or use the arrows to
 * move between days; future days are never shown.
 */
#[Lazy]
class Today extends NativeComponent
{
    use ConfirmsSave;
    use LoadsWithSkeleton;
    use ShowsTour;

    /** Days in the row of dots under the sky. */
    private const WEEK_DAYS = 7;

    /**
     * Where the tour's spots start among the scroll view's children, which
     * differ by design (today/arc, today/timeline, today/star): the header
     * first, the amal next, the copy button last.
     *
     * @return array<string, int>
     */
    private function tourSpotItemsFor(string $style, int $total, bool $hasTasbih, int $otherGroups, int $blocks): array
    {
        $isEmpty = $total === 0 ? 1 : 0;
        $items = match ($style) {
            TodayStyle::TIMELINE => 1 + ($isEmpty === 1 ? 1 : $blocks) + 1,
            TodayStyle::STAR => 3 + intdiv($otherGroups + 1, 2) + ($hasTasbih && $otherGroups % 2 === 0 ? 1 : 0) + $isEmpty + 1,
            default => 2 + (1 - $isEmpty) + ($hasTasbih ? 1 : 0) + $otherGroups + $isEmpty + 1,
        };

        return ['header' => 0, 'amal' => 1, 'copy' => $items - 1];
    }

    /** Day being viewed, Y-m-d. */
    public string $date = '';

    public bool $celebrating = false;

    public ?int $tasbihItemId = null;

    /** True while the user is on "today" rather than browsing a past day. */
    public bool $followsToday = true;

    /** Side the shown day slid in from on the last day change: left, right or null. */
    public ?string $slideFrom = null;

    /** Day (Y-m-d) the completion celebration last played, so it plays once per day. */
    public ?string $celebratedOn = null;

    /** Words on the gold ribbon; null shows the copy confirmation. */
    public ?string $ribbonTitle = null;

    public ?string $ribbonHint = null;

    /** Category (AmalCategory value) in the sheet of the star look; kept while the sheet slides away. */
    public string $sheetCategory = '';

    public bool $sheetOpen = false;

    public function mount(): void
    {
        $this->date = $this->today()->toDateString();

        if (Onboarding::isDue() && ! AppTour::isActive()) {
            $this->replace('/welcome');

            return;
        }

        $this->catchUpWithReminders();
        $this->syncTasbihItem();
        $this->applyTheme();
        Splash::keepStill(Preferences::flag('reduce_motion'));
    }

    /**
     * The app opens on Today: a light or dark choice from Settings is applied
     * here, once per launch ("system" is Android's own default).
     */
    private function applyTheme(): void
    {
        $theme = Preferences::theme();

        if ($theme !== 'system') {
            System::setAppearance($theme);
        }
    }

    /**
     * Back from the background: tick what was marked done on notifications
     * meanwhile and re-plan the week of reminders (prayer times move daily).
     */
    #[On(AppForegrounded::class)]
    public function foregrounded(): void
    {
        AppTimezone::refresh(fn (): ?string => Device::getTimezone());
        $this->catchUpWithReminders();

        if ($this->followsToday && ! $this->isShowingToday()) {
            $this->goTo($this->today());
        }
    }

    /**
     * Coming back to the app after midnight while it showed "today" moves on
     * to the new today instead of leaving yesterday on screen.
     */
    public function onResume(): void
    {
        AppTimezone::refresh(fn (): ?string => Device::getTimezone());
        $this->celebrating = false;

        if ($this->followsToday && ! $this->isShowingToday()) {
            $this->goTo($this->today());

            return;
        }

        // The editor may have removed, paused or retimed the chosen counter.
        $this->syncTasbihItem();
    }

    public function navigationOptions(): ?NavBarOptions
    {
        return NavBarOptions::make()->hidden();
    }

    public function navTitle(): string
    {
        return __('app.titles.today');
    }

    public function toggle(int $itemId): void
    {
        if ($this->heldBackByProhibitedTime($itemId)) {
            return;
        }

        $this->logAndMaybeCelebrate($itemId, fn (AmalLogger $logger, AmalItem $item, CarbonImmutable $day) => $logger->toggle($item, $day));
    }

    /**
     * A nafl salah is not ticked during a prohibited time today; the ribbon
     * says why. Unticking, other days and other amal are never held back.
     */
    private function heldBackByProhibitedTime(int $itemId): bool
    {
        $item = AmalItem::find($itemId);
        $now = CarbonImmutable::now();

        if ($item === null || $item->key === null || ! $this->day()->isSameDay($now)) {
            return false;
        }

        $window = app(ProhibitedTimeService::class)->blocksNafl($item->key, $now);
        $alreadyDone = DailyLog::where('amal_item_id', $item->id)->whereDate('date', $this->day()->toDateString())->where('done', true)->exists();
        if ($window === null || $alreadyDone) {
            return false;
        }

        $this->ribbonTitle = __('prayer.prohibited.blocked');
        $this->ribbonHint = __('prayer.prohibited.blocked_hint', [
            'reason' => __('prayer.prohibited.'.$window->kind),
            'time' => DateText::time($window->end),
        ]);
        $this->confirmSaved();

        return true;
    }

    public function increment(int $itemId): void
    {
        $this->logAndMaybeCelebrate($itemId, fn (AmalLogger $logger, AmalItem $item, CarbonImmutable $day) => $logger->increment($item, $day));
    }

    public function resetCount(int $itemId): void
    {
        $item = AmalItem::find($itemId);

        if ($item !== null) {
            app(AmalLogger::class)->reset($item, $this->day());
        }
    }

    public function toggleTag(int $itemId): void
    {
        $item = AmalItem::find($itemId);

        if ($item !== null) {
            app(AmalLogger::class)->toggleTag($item, $this->day());
        }
    }

    public function selectTasbih(int $itemId): void
    {
        $this->tasbihItemId = $itemId;
    }

    public function tapTasbih(): void
    {
        if ($this->tasbihItemId === null) {
            return;
        }

        $felt = $this->logAndMaybeCelebrate($this->tasbihItemId, fn (AmalLogger $logger, AmalItem $item, CarbonImmutable $day) => $logger->increment($item, $day));

        if (! $felt) {
            Haptic::select();
        }
    }

    public function openPrayerSettings(): void
    {
        $this->navigate('/prayer');
    }

    /** The day on show as text on the clipboard, confirmed by the gold ribbon. */
    public function copyDay(): void
    {
        $day = $this->day();
        $text = app(DayText::class)->render($day, app(ChecklistService::class)->forDate($day));

        if (AmalDevice::copyText($text, __('amal.copy.title'))) {
            $this->ribbonTitle = null;
            $this->ribbonHint = null;
            $this->confirmSaved();
        }
    }

    public function openAdhkar(string $key): void
    {
        $this->navigate('/adhkar/'.($key === 'evening_adhkar' ? 'evening' : 'morning'));
    }

    public function openEditor(): void
    {
        $this->navigate('/amal');
    }

    /**
     * @param  int  $position  position in AmalCategory::cases()
     */
    public function openCategory(int $position): void
    {
        $category = AmalCategory::cases()[$position] ?? null;

        if ($category !== null) {
            $this->sheetCategory = $category->value;
            $this->sheetOpen = true;
        }
    }

    public function closeCategory(): void
    {
        $this->sheetOpen = false;
    }

    public function closeCelebration(): void
    {
        $this->celebrating = false;
    }

    public function previousDay(): void
    {
        $this->goTo($this->day()->subDay());
    }

    public function nextDay(): void
    {
        $this->goTo($this->day()->addDay());
    }

    public function goToToday(): void
    {
        $this->goTo($this->today());
    }

    /**
     * A dot of the week under the sky: jumps to that day.
     */
    public function goToDate(string $date): void
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return;
        }

        $this->goTo(CarbonImmutable::parse($date, $this->today()->timezone));
    }

    /**
     * Swipe right reveals the previous day, swipe left the next one (book-like).
     */
    public function onSwipe(string $direction): void
    {
        match ($direction) {
            'right' => $this->previousDay(),
            'left' => $this->nextDay(),
            default => null,
        };
    }

    protected function skeleton(): string
    {
        return 'today';
    }

    public function render(): View
    {
        AppTimezone::refresh(fn (): ?string => Device::getTimezone());

        $day = $this->day();
        $groups = app(ChecklistService::class)->forDate($day);
        $progress = app(Scoring::class)->forGroups($groups);
        $counters = $this->counterEntries($groups);
        $tasbihId = $this->resolveTasbihItem($counters);
        $style = TodayStyle::current();
        $isToday = $this->isShowingToday();
        $prayer = $isToday ? $this->prayerCard() : null;
        $times = app(PrayerTimeService::class)->forDate($isToday ? CarbonImmutable::instance(Date::now()) : $day);
        $fard = $this->groupOf($groups, AmalCategory::FardSalah);

        $otherGroups = array_values(array_filter($groups, fn (ChecklistGroup $group): bool => $group !== $fard));
        $blocks = $style === TodayStyle::TIMELINE
            ? app(DayTimeline::class)->arrange($groups, $times, $prayer['current'] ?? null, $prayer['next']['name'] ?? null)
            : [];
        $tasbih = collect($counters)->first(fn (ChecklistEntry $entry): bool => $entry->item->id === $tasbihId);

        $entrance = $this->entrance();
        if (! $entrance['entering']) {
            $this->slideFrom = null;
        }

        return view('native.today', [
            ...$this->tourCard('/', $this->tourSpotItemsFor($style, $progress->total, $tasbih !== null, count($otherGroups), count($blocks))),
            ...$entrance,
            'slideFrom' => $entrance['entering'] ? $this->slideFrom : null,
            'week' => $this->week($day),
            ...$this->saveFeedback(),
            'hijri' => app(HijriCalendar::class)->forDate($day),
            'greeting' => Onboarding::greeting(),
            'location' => PrayerLocation::label(),
            'style' => $style,
            'sky' => $isToday ? SkyArc::now(CarbonImmutable::instance(Date::now()), app(PrayerTimeService::class)) : SkyArc::pastDay(CarbonImmutable::instance($day), app(PrayerTimeService::class)),
            'prayer' => $prayer,
            'isToday' => $isToday,
            'fard' => $fard,
            'salah' => $this->salahRow($fard, $times, $prayer['next']['name'] ?? null),
            'ownFard' => $this->ownFard($fard),
            'otherGroups' => $otherGroups,
            'blocks' => $blocks,
            'sheetGroup' => $this->groupOf($groups, AmalCategory::tryFrom($this->sheetCategory)),
            'groups' => $groups,
            'progress' => $progress,
            'counters' => $counters,
            'tasbih' => $tasbih,
            'tasbihId' => $tasbihId,
        ]);
    }

    /**
     * Run a log write; tick softly when the item becomes done, and celebrate
     * the first time today's list becomes complete. Returns whether a haptic played.
     *
     * @param  \Closure(AmalLogger, AmalItem, CarbonImmutable): mixed  $write
     */
    private function logAndMaybeCelebrate(int $itemId, \Closure $write): bool
    {
        $day = $this->day();
        $checklist = app(ChecklistService::class);
        $scoring = app(Scoring::class);

        $groups = $checklist->forDate($day);
        $entry = $this->entryFor($groups, $itemId);
        $item = $entry?->item ?? AmalItem::find($itemId);

        if ($item === null) {
            return false;
        }

        $wasDone = $entry?->isDone ?? false;
        $wasComplete = $scoring->forGroups($groups)->isComplete();

        try {
            $write(app(AmalLogger::class), $item, $day);
        } catch (InvalidArgumentException) {
            return false;
        }

        $after = $checklist->forDate($day);
        $isComplete = $scoring->forGroups($after)->isComplete();

        // The nightly muhasabah reminder rings only while amal are left today
        // (a sync refreshes the home-screen widgets too).
        if ($this->isShowingToday() && $wasComplete !== $isComplete) {
            app(ReminderScheduler::class)->sync();
        } elseif ($this->isShowingToday()) {
            app(HomeWidget::class)->push();
        }

        if (! $wasComplete && $isComplete && $this->shouldCelebrate()) {
            $this->celebrating = true;
            $this->celebratedOn = $this->date;
            $this->playCelebrationSound();
            Haptic::celebrate();

            return true;
        }

        if (! $wasDone && ($this->entryFor($after, $itemId)?->isDone ?? false)) {
            Haptic::tick();

            return true;
        }

        return false;
    }

    /**
     * @return array{next: array{name: string, at: CarbonImmutable}, next_label: string, next_icon: string, current: ?string, countdown: string, times: array<string, CarbonImmutable>, location: string, a11y: string}
     */
    private function prayerCard(): array
    {
        $now = CarbonImmutable::instance(Date::now());
        $service = app(PrayerTimeService::class);
        $next = $service->next($now);
        $day = $service->forDate($now);
        $minutes = (int) ceil($now->diffInSeconds($next['at']) / 60);
        $nextName = app(JumuahService::class)->prayerName($next['name'], $next['at']);
        $countdown = __('prayer.in', ['time' => BanglaNumber::digits($minutes >= 60
            ? __('prayer.hours_minutes', ['h' => intdiv($minutes, 60), 'm' => $minutes % 60])
            : __('prayer.minutes', ['m' => $minutes]))]);

        return [
            'next' => $next,
            'next_label' => __('prayer.names.'.$nextName),
            'next_icon' => $nextName,
            'current' => $service->current($now),
            'countdown' => $countdown,
            'times' => array_combine(PrayerDay::PRAYERS, array_map(fn (string $name): CarbonImmutable => $day->at($name), PrayerDay::PRAYERS)),
            'location' => PrayerLocation::label(),
            'a11y' => __('prayer.next').': '.__('prayer.names.'.$nextName).', '.$countdown,
        ];
    }

    /**
     * The five prayers of the day with their times and, where the list has
     * them, their entries.
     *
     * @return list<array{name: string, icon: string, label: string, time: CarbonImmutable, entry: ?ChecklistEntry, isNext: bool}>
     */
    private function salahRow(?ChecklistGroup $fard, PrayerDay $times, ?string $next): array
    {
        $entries = collect($fard?->entries)->keyBy(fn (ChecklistEntry $entry): string => (string) $entry->item->key);
        $jumuah = app(JumuahService::class);

        return array_map(fn (string $name): array => [
            'name' => $name,
            'icon' => $jumuah->prayerName($name, $times->date),
            'label' => $jumuah->prayerName($name, $times->date) === 'jumuah' ? __('prayer.names.jumuah') : ($entries->get($name)?->item->name ?? __('prayer.names.'.$name)),
            'time' => $times->at($name),
            'entry' => $entries->get($name),
            'isNext' => $name === $next,
        ], PrayerDay::PRAYERS);
    }

    /**
     * Amal the user added to the fard prayers; they get rows of their own.
     *
     * @return list<ChecklistEntry>
     */
    private function ownFard(?ChecklistGroup $fard): array
    {
        return array_values(array_filter(
            $fard->entries ?? [],
            fn (ChecklistEntry $entry): bool => ! in_array($entry->item->key, PrayerDay::PRAYERS, true),
        ));
    }

    /**
     * @param  list<ChecklistGroup>  $groups
     */
    private function groupOf(array $groups, ?AmalCategory $category): ?ChecklistGroup
    {
        return collect($groups)->first(fn (ChecklistGroup $group): bool => $group->category === $category);
    }

    private function catchUpWithReminders(): void
    {
        app(ReminderInbox::class)->collect();
        app(ReminderScheduler::class)->sync();
    }

    private function playCelebrationSound(): void
    {
        if (! config('amal.celebration.sound')) {
            return;
        }

        MediaPlayer::play(public_path(config('amal.celebration.sound_file')), [
            'loop' => false,
            'volume' => (float) config('amal.celebration.sound_volume'),
        ]);
    }

    private function shouldCelebrate(): bool
    {
        return $this->isShowingToday() && $this->celebratedOn !== $this->date;
    }

    /**
     * @param  list<ChecklistGroup>  $groups
     */
    private function entryFor(array $groups, int $itemId): ?ChecklistEntry
    {
        foreach ($groups as $group) {
            foreach ($group->entries as $entry) {
                if ($entry->item->id === $itemId) {
                    return $entry;
                }
            }
        }

        return null;
    }

    private function goTo(CarbonImmutable $target): void
    {
        if ($target->greaterThan($this->today())) {
            return;
        }

        $current = $this->day();
        if (! $target->isSameDay($current)) {
            // The new day slides in from the side it lies on, then settles (App\Support\Entrance).
            $this->slideFrom = $target->lessThan($current) ? 'left' : 'right';
            $this->contentShownAtMs = null;
        }

        $this->date = $target->toDateString();
        $this->followsToday = $target->isSameDay($this->today());
        $this->celebrating = false;
        $this->sheetOpen = false;
        $this->syncTasbihItem();
    }

    private function syncTasbihItem(): void
    {
        $groups = app(ChecklistService::class)->forDate($this->day());
        $this->tasbihItemId = $this->resolveTasbihItem($this->counterEntries($groups));
    }

    /**
     * The week of dots under the sky: seven days up to today, or around the
     * shown day when it is further back.
     *
     * @return list<array{date: string, label: string, current: bool}>
     */
    private function week(CarbonImmutable $shown): array
    {
        $today = $this->today()->startOfDay();
        $end = $shown->startOfDay()->greaterThan($today->subDays(self::WEEK_DAYS - 1)) ? $today : $shown->startOfDay()->addDays(intdiv(self::WEEK_DAYS, 2));
        $days = [];
        for ($back = self::WEEK_DAYS - 1; $back >= 0; $back--) {
            $day = $end->subDays($back);
            $days[] = ['date' => $day->toDateString(), 'label' => DateText::nearDay($day), 'current' => $day->isSameDay($shown)];
        }

        return $days;
    }

    private function day(): CarbonImmutable
    {
        return $this->date === ''
            ? $this->today()
            : CarbonImmutable::parse($this->date);
    }

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::parse(Date::today()->toDateString());
    }

    private function isShowingToday(): bool
    {
        return $this->day()->isSameDay($this->today());
    }

    /**
     * @param  list<ChecklistGroup>  $groups
     * @return list<ChecklistEntry>
     */
    private function counterEntries(array $groups): array
    {
        return collect($groups)
            ->flatMap(fn (ChecklistGroup $group): array => $group->entries)
            ->filter(fn (ChecklistEntry $entry): bool => $entry->item->isCounter())
            ->values()
            ->all();
    }

    /**
     * Keep the chosen counter if it is still due today; otherwise prefer
     * istighfar, then the first counter.
     *
     * @param  list<ChecklistEntry>  $counters
     */
    private function resolveTasbihItem(array $counters): ?int
    {
        $ids = array_map(fn (ChecklistEntry $entry): int => $entry->item->id, $counters);

        if ($this->tasbihItemId !== null && in_array($this->tasbihItemId, $ids, true)) {
            return $this->tasbihItemId;
        }

        $istighfar = collect($counters)->first(fn (ChecklistEntry $entry): bool => $entry->item->key === 'istighfar');

        return $istighfar?->item->id ?? ($ids[0] ?? null);
    }
}
