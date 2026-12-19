<?php

namespace App\NativeComponents;

use App\Data\ChecklistEntry;
use App\Data\ChecklistGroup;
use App\Models\AmalItem;
use App\Services\AmalLogger;
use App\Services\ChecklistService;
use App\Services\HijriCalendar;
use App\Services\PrayerTimeService;
use App\Services\ReminderInbox;
use App\Services\ReminderScheduler;
use App\Services\Scoring;
use App\Support\AppTimezone;
use App\Support\BeadRing;
use App\Support\Concerns\LoadsWithSkeleton;
use App\Support\DateText;
use App\Support\Onboarding;
use App\Support\Preferences;
use App\Support\Haptic;
use App\Support\Prayer\PrayerDay;
use App\Support\Prayer\PrayerLocation;
use App\Support\BanglaNumber;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;
use InvalidArgumentException;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Attributes\On;
use Native\Mobile\Edge\Layouts\Builders\NavBarOptions;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Facades\System;
use Native\Mobile\Events\App\AppForegrounded;
use Native\Mobile\Facades\Device;
use NativePHP\MediaPlayer\Facades\MediaPlayer;

/**
 * Home tab: the day's checklist with its mihrab header, bead progress ring,
 * quick tasbih and per-category cards. Swipe or use the arrows to move
 * between days; future days are never shown.
 */
#[Lazy]
class Today extends NativeComponent
{
    use LoadsWithSkeleton;

    /** Day being viewed, Y-m-d. */
    public string $date = '';

    public bool $celebrating = false;

    public ?int $tasbihItemId = null;

    /** True while the user is on "today" rather than browsing a past day. */
    public bool $followsToday = true;

    /** Day (Y-m-d) the completion celebration last played, so it plays once per day. */
    public ?string $celebratedOn = null;

    public function mount(): void
    {
        $this->date = $this->today()->toDateString();

        if (Onboarding::isDue()) {
            $this->replace('/welcome');

            return;
        }

        $this->catchUpWithReminders();
        $this->syncTasbihItem();
        $this->applyTheme();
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
        $this->logAndMaybeCelebrate($itemId, fn (AmalLogger $logger, AmalItem $item, CarbonImmutable $day) => $logger->toggle($item, $day));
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

    public function openEditor(): void
    {
        $this->navigate('/amal');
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
        $ring = new BeadRing;

        return view('native.today', [
            ...$this->entrance(),
            'dateLine' => $this->dateLine($day),
            'hijriLine' => app(HijriCalendar::class)->forDate($day)->label(),
            'greeting' => Onboarding::greeting(),
            'prayer' => $this->isShowingToday() ? $this->prayerCard() : null,
            'isToday' => $this->isShowingToday(),
            'groups' => $groups,
            'progress' => $progress,
            'ring' => $ring,
            'filledBeads' => $ring->filledCount($progress->ratio()),
            'counters' => $counters,
            'tasbih' => collect($counters)->first(fn (ChecklistEntry $entry): bool => $entry->item->id === $tasbihId),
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

        // The nightly muhasabah reminder rings only while amal are left today.
        if ($this->isShowingToday() && $wasComplete !== $isComplete) {
            app(ReminderScheduler::class)->sync();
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
     * @return array{next: array{name: string, at: CarbonImmutable}, current: ?string, countdown: string, times: array<string, CarbonImmutable>, location: string, a11y: string}
     */
    private function prayerCard(): array
    {
        $now = CarbonImmutable::instance(Date::now());
        $service = app(PrayerTimeService::class);
        $next = $service->next($now);
        $day = $service->forDate($now);
        $minutes = (int) ceil($now->diffInSeconds($next['at']) / 60);
        $countdown = __('prayer.in', ['time' => BanglaNumber::digits($minutes >= 60
            ? __('prayer.hours_minutes', ['h' => intdiv($minutes, 60), 'm' => $minutes % 60])
            : __('prayer.minutes', ['m' => $minutes]))]);

        return [
            'next' => $next,
            'current' => $service->current($now),
            'countdown' => $countdown,
            'times' => array_combine(PrayerDay::PRAYERS, array_map(fn (string $name): CarbonImmutable => $day->at($name), PrayerDay::PRAYERS)),
            'location' => PrayerLocation::label(),
            'a11y' => __('prayer.next').': '.__('prayer.names.'.$next['name']).', '.$countdown,
        ];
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

        $this->date = $target->toDateString();
        $this->followsToday = $target->isSameDay($this->today());
        $this->celebrating = false;
        $this->syncTasbihItem();
    }

    private function syncTasbihItem(): void
    {
        $groups = app(ChecklistService::class)->forDate($this->day());
        $this->tasbihItemId = $this->resolveTasbihItem($this->counterEntries($groups));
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
     * e.g. "শনিবার, ১৯ ডিসেম্বর ২০২৬" or "Saturday, 19 December 2026".
     * Hijri joins this line in Phase 5.
     */
    private function dateLine(CarbonImmutable $day): string
    {
        return DateText::long($day);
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
