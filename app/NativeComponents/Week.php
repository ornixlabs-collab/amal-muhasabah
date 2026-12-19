<?php

namespace App\NativeComponents;

use App\Models\AmalItem;
use App\Services\AmalLogger;
use App\Services\MuhasabahService;
use App\Services\WeekReportService;
use App\Support\AppTimezone;
use App\Support\Concerns\LoadsWithSkeleton;
use App\Support\Concerns\ShowsTour;
use App\Support\Haptic;
use App\Support\JournalWeek;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;
use InvalidArgumentException;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\Layouts\Builders\NavBarOptions;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Facades\Device;

/**
 * Week tab: the journal week (Saturday to Friday) as a printed-style grid
 * with tap-to-toggle cells, row totals, daily scores and the weekly score,
 * plus the way into that week's muhasabah.
 */
#[Lazy]
class Week extends NativeComponent
{
    use LoadsWithSkeleton;
    use ShowsTour;

    /**
     * Where the tour's spots start among the scroll view's children: the
     * title, the week switcher, the summary, the muhasabah, then the grid.
     *
     * @return array<string, int>
     */
    protected function tourSpotItems(): array
    {
        return ['summary' => 2, 'muhasabah' => 3, 'grid' => 4];
    }

    /** First day (Y-m-d) of the week on screen. */
    public string $weekStart = '';

    /** True while showing the current week, so it moves on with the calendar. */
    public bool $followsCurrent = true;

    public function mount(): void
    {
        $this->weekStart = $this->currentStart()->toDateString();
    }

    public function onResume(): void
    {
        AppTimezone::refresh(fn (): ?string => Device::getTimezone());

        if ($this->followsCurrent) {
            $this->weekStart = $this->currentStart()->toDateString();
        }
    }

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
        return __('app.titles.week');
    }

    public function previousWeek(): void
    {
        $this->goTo($this->start()->subWeek());
    }

    public function nextWeek(): void
    {
        $this->goTo($this->start()->addWeek());
    }

    public function goToCurrentWeek(): void
    {
        $this->goTo($this->currentStart());
    }

    /** Swipe right for the previous week, left for the next. */
    public function onSwipe(string $direction): void
    {
        match ($direction) {
            'right' => $this->previousWeek(),
            'left' => $this->nextWeek(),
            default => null,
        };
    }

    /**
     * @param  int  $offset  day of the week on screen, 0 = Saturday … 6 = Friday
     */
    public function toggleCell(int $itemId, int $offset): void
    {
        $item = AmalItem::find($itemId);

        if ($item === null || $offset < 0 || $offset > 6) {
            return;
        }

        $day = $this->start()->addDays($offset);

        try {
            $log = app(AmalLogger::class)->toggle($item, $day);
        } catch (InvalidArgumentException) {
            return;
        }

        if ($item->isDoneBy($log)) {
            Haptic::tick();
        }
    }

    public function openMuhasabah(): void
    {
        $this->navigate("/week/{$this->weekStart}/muhasabah");
    }

    public function openHistory(): void
    {
        $this->navigate('/muhasabah');
    }

    protected function skeleton(): string
    {
        return 'week';
    }

    public function render(): View
    {
        AppTimezone::refresh(fn (): ?string => Device::getTimezone());

        $report = app(WeekReportService::class)->forWeek($this->start());
        $entry = app(MuhasabahService::class)->forWeek($this->start());
        $today = $this->today();

        return view('native.week', [
            ...$this->tourCard('/week'),
            ...$this->entrance(),
            'screenTitle' => $this->navTitle(),
            'report' => $report,
            'entry' => $entry,
            'isCurrent' => $report->isCurrentWeek,
            'isFriday' => $report->isCurrentWeek && $today->isSameDay($report->end()),
        ]);
    }

    private function goTo(CarbonInterface $target): void
    {
        $start = JournalWeek::startOf($target);

        if ($start->greaterThan($this->currentStart())) {
            return;
        }

        $this->weekStart = $start->toDateString();
        $this->followsCurrent = $start->isSameDay($this->currentStart());
    }

    private function start(): CarbonImmutable
    {
        return $this->weekStart === '' ? $this->currentStart() : CarbonImmutable::parse($this->weekStart);
    }

    private function currentStart(): CarbonImmutable
    {
        return JournalWeek::startOf($this->today());
    }

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::parse(Date::today()->toDateString());
    }
}
