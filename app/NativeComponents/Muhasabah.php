<?php

namespace App\NativeComponents;

use App\Data\WeekReport;
use App\Models\WeeklyMuhasabah;
use App\Services\MuhasabahService;
use App\Services\WeekReportService;
use App\Support\Concerns\ConfirmsSave;
use App\Support\Concerns\LoadsWithSkeleton;
use App\Support\Haptic;
use App\Support\JournalWeek;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\Concerns\ValidatesInput;
use Native\Mobile\Edge\Layouts\Builders\TabBarOptions;
use Native\Mobile\Edge\NativeComponent;

/**
 * The weekly muhasabah for one journal week (route /week/{week}/muhasabah):
 * score summary, heart state and the written reflection.
 */
#[Lazy]
class Muhasabah extends NativeComponent
{
    use ConfirmsSave;
    use LoadsWithSkeleton;
    use ValidatesInput;

    /** Any day of the week from the route; normalised to the week's first day. */
    public string $week = '';

    public ?int $heartRating = null;

    public string $wentWell = '';

    public string $shortfalls = '';

    public string $tawbah = '';

    /** Three resolutions as scalars: native:model reads a dotted array path wrongly. */
    public string $resolution1 = '';

    public string $resolution2 = '';

    public string $resolution3 = '';

    public string $learned = '';

    /** Week score, built on mount and after saving rather than on every keystroke. */
    private ?WeekReport $report = null;

    /** Service field => this screen's property, so errors land on the right input. */
    private const ERROR_KEYS = [
        'heart_rating' => 'heartRating',
        'went_well' => 'wentWell',
        'shortfalls' => 'shortfalls',
        'tawbah' => 'tawbah',
        'learned' => 'learned',
        'resolutions.0' => 'resolution1',
        'resolutions.1' => 'resolution2',
        'resolutions.2' => 'resolution3',
    ];

    public function mount(): void
    {
        $this->week = JournalWeek::startOf($this->parsedWeek())->toDateString();
        $this->fillFrom(app(MuhasabahService::class)->forWeek($this->start()));
    }

    public function navTitle(): string
    {
        return __('week.muhasabah.title');
    }

    public function tabBarOptions(): ?TabBarOptions
    {
        return TabBarOptions::make()->hidden();
    }

    /** Tapping the chosen heart again clears the rating. */
    public function setHeart(int $rating): void
    {
        $this->heartRating = $this->heartRating === $rating ? null : $rating;
        Haptic::select();
    }

    public function save(): void
    {
        $this->resetValidation();
        $this->clearSaveConfirmation();

        try {
            app(MuhasabahService::class)->save($this->start(), [
                'heart_rating' => $this->heartRating,
                'went_well' => $this->wentWell,
                'shortfalls' => $this->shortfalls,
                'tawbah' => $this->tawbah,
                'resolutions' => [$this->resolution1, $this->resolution2, $this->resolution3],
                'learned' => $this->learned,
            ]);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages($this->onScreenKeys($exception->errors()));
        }

        $this->report = null;
        $this->confirmSaved();
    }

    protected function skeleton(): string
    {
        return 'muhasabah';
    }

    public function render(): View
    {
        $started = ! $this->start()->greaterThan(Date::today());

        return view('native.muhasabah', [
            ...$this->entrance(),
            'report' => $started ? ($this->report ??= app(WeekReportService::class)->forWeek($this->start())) : null,
            'start' => $this->start(),
            'started' => $started,
            'maxHeart' => WeeklyMuhasabah::MAX_HEART,
            ...$this->saveFeedback(),
        ]);
    }

    private function fillFrom(WeeklyMuhasabah $entry): void
    {
        $this->heartRating = $entry->heart_rating;
        $this->wentWell = $entry->went_well ?? '';
        $this->shortfalls = $entry->shortfalls ?? '';
        $this->tawbah = $entry->tawbah ?? '';
        [$this->resolution1, $this->resolution2, $this->resolution3] = array_pad($entry->resolutions, WeeklyMuhasabah::RESOLUTIONS, '');
        $this->learned = $entry->learned ?? '';
    }

    /**
     * @param  array<string, list<string>>  $errors
     * @return array<string, list<string>>
     */
    private function onScreenKeys(array $errors): array
    {
        $renamed = [];

        foreach ($errors as $key => $messages) {
            $renamed[self::ERROR_KEYS[$key] ?? $key] = $messages;
        }

        return $renamed;
    }

    private function parsedWeek(): CarbonImmutable
    {
        $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $this->week);

        return $parsed === false ? CarbonImmutable::parse(Date::today()->toDateString()) : $parsed;
    }

    private function start(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->week);
    }
}
