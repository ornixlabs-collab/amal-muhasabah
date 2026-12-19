<?php

namespace App\NativeComponents;

use App\Data\MonthReport;
use App\Models\DailyLog;
use App\Services\MonthReportService;
use App\Services\ReflectionService;
use App\Support\Concerns\ConfirmsSave;
use App\Support\Concerns\LoadsWithSkeleton;
use App\Support\Reveal;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Attributes\Locked;
use Native\Mobile\Edge\Concerns\ValidatesInput;
use Native\Mobile\Edge\Layouts\Builders\TabBarOptions;
use Native\Mobile\Edge\NativeComponent;

/**
 * The monthly review: weekly score bars, full days, streaks, the most
 * consistent and weakest amal, a category heatmap and end-of-month notes.
 */
#[Lazy]
class MonthReview extends NativeComponent
{
    use ConfirmsSave;
    use LoadsWithSkeleton;
    use ValidatesInput;

    /** Route parameter, "YYYY-MM". */
    public string $month = '';

    public string $notes = '';

    /** When the bars started to rise, in ms since the epoch. */
    #[Locked]
    public ?int $openedAtMs = null;

    private ?MonthReport $report = null;

    public function mount(): void
    {
        $this->showMonth($this->parsedMonth());
    }

    public function onResume(): void
    {
        $this->report = null;
    }

    public function navTitle(): string
    {
        return __('review.title');
    }

    public function tabBarOptions(): ?TabBarOptions
    {
        return TabBarOptions::make()->hidden();
    }

    public function previousMonth(): void
    {
        if (! $this->isEarliestMonth()) {
            $this->switchTo($this->first()->subMonth());
        }
    }

    public function nextMonth(): void
    {
        if (! $this->isCurrentMonth()) {
            $this->switchTo($this->first()->addMonth());
        }
    }

    public function goToCurrentMonth(): void
    {
        $this->switchTo($this->today());
    }

    public function onSwipe(string $direction): void
    {
        match ($direction) {
            'right' => $this->previousMonth(),
            'left' => $this->nextMonth(),
            default => null,
        };
    }

    public function saveNotes(): void
    {
        $this->resetValidation();
        $this->clearSaveConfirmation();

        app(ReflectionService::class)->save($this->first(), 'notes', $this->notes);

        $this->confirmSaved();
    }

    protected function skeleton(): string
    {
        return 'review';
    }

    public function render(): View
    {
        $now = Date::now()->getTimestampMs();

        return view('native.month-review', [
            ...$this->entrance(),
            'report' => $this->report ??= app(MonthReportService::class)->forMonth($this->first()),
            'isCurrent' => $this->isCurrentMonth(),
            'isEarliest' => $this->isEarliestMonth(),
            'revealed' => Reveal::isRevealed($this->openedAtMs, $now),
            'revealing' => Reveal::isRunning($this->openedAtMs, $now),
            ...$this->saveFeedback(),
        ]);
    }

    /**
     * Leaving a month saves notes written but not yet saved. Notes that are
     * too long keep the month on screen with the error on the field.
     *
     * @throws ValidationException
     */
    private function switchTo(CarbonImmutable $date): void
    {
        $reflections = app(ReflectionService::class);

        if ($this->notes !== (string) $reflections->forMonth($this->first())->notes) {
            $reflections->save($this->first(), 'notes', $this->notes);
        }

        $this->showMonth($date);
    }

    private function showMonth(CarbonImmutable $date): void
    {
        $this->month = $date->format('Y-m');
        $this->notes = (string) app(ReflectionService::class)->forMonth($date)->notes;
        $this->report = null;
        $this->openedAtMs = Date::now()->getTimestampMs();
        $this->clearSaveConfirmation();
        $this->resetValidation();
    }

    /** The route month, kept between the first logged month and this one. */
    private function parsedMonth(): CarbonImmutable
    {
        try {
            $parsed = CarbonImmutable::createFromFormat('!Y-m', $this->month);
        } catch (InvalidFormatException) {
            return $this->today();
        }

        return match (true) {
            $parsed === false, $parsed->greaterThan($this->today()) => $this->today(),
            $parsed->lessThan($this->earliestMonth()) => $this->earliestMonth(),
            default => $parsed,
        };
    }

    /** The month of the first log; nothing before it has anything to show. */
    private function earliestMonth(): CarbonImmutable
    {
        $first = DailyLog::query()->min('date');
        $month = CarbonImmutable::parse(($first ?? $this->today()->toDateString()))->startOfMonth();

        return $month->greaterThan($this->today()) ? $this->today()->startOfMonth() : $month;
    }

    private function isEarliestMonth(): bool
    {
        return ! $this->first()->greaterThan($this->earliestMonth());
    }

    private function first(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m', $this->month);
    }

    private function isCurrentMonth(): bool
    {
        return $this->first()->isSameMonth($this->today());
    }

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::parse(Date::today()->toDateString());
    }
}
