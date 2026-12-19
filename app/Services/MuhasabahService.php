<?php

namespace App\Services;

use App\Models\WeeklyMuhasabah;
use App\Support\JournalWeek;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Reads and writes the weekly muhasabah. One entry per journal week.
 */
class MuhasabahService
{
    private const TEXT_LIMIT = 2000;

    private const RESOLUTION_LIMIT = 200;

    public function __construct(private WeekReportService $reports) {}

    /**
     * The saved entry for the week containing $date, or a fresh unsaved one.
     */
    public function forWeek(CarbonInterface $date): WeeklyMuhasabah
    {
        $start = JournalWeek::startOf($date)->toDateString();

        return WeeklyMuhasabah::query()->whereDate('week_start', $start)->first()
            ?? new WeeklyMuhasabah(['week_start' => $start]);
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     * @throws InvalidArgumentException for a week that has not started
     */
    public function save(CarbonInterface $date, array $input): WeeklyMuhasabah
    {
        $start = JournalWeek::startOf($date);

        if ($start->greaterThan(Date::today())) {
            throw new InvalidArgumentException('A muhasabah cannot be written for a future week.');
        }

        $data = Validator::make($input, [
            'heart_rating' => ['nullable', 'integer', 'between:1,'.WeeklyMuhasabah::MAX_HEART],
            'went_well' => ['nullable', 'string', 'max:'.self::TEXT_LIMIT],
            'shortfalls' => ['nullable', 'string', 'max:'.self::TEXT_LIMIT],
            'tawbah' => ['nullable', 'string', 'max:'.self::TEXT_LIMIT],
            'learned' => ['nullable', 'string', 'max:'.self::TEXT_LIMIT],
            'resolutions' => ['nullable', 'array', 'max:'.WeeklyMuhasabah::RESOLUTIONS],
            'resolutions.*' => ['nullable', 'string', 'max:'.self::RESOLUTION_LIMIT],
        ], [
            'heart_rating.*' => __('week.muhasabah.errors.heart'),
            '*.max' => __('week.muhasabah.errors.too_long'),
            'resolutions.*.max' => __('week.muhasabah.errors.too_long'),
        ])->validate();

        $report = $this->reports->forWeek($start);
        $entry = $this->forWeek($start);

        $entry->fill([
            'heart_rating' => $data['heart_rating'] ?? null,
            'went_well' => $this->text($data['went_well'] ?? null),
            'shortfalls' => $this->text($data['shortfalls'] ?? null),
            'tawbah' => $this->text($data['tawbah'] ?? null),
            'learned' => $this->text($data['learned'] ?? null),
            'resolutions' => $this->resolutions($data['resolutions'] ?? []),
            'score_done' => $report->done,
            'score_due' => $report->due,
        ])->save();

        return $entry;
    }

    /**
     * Saved entries, newest week first.
     *
     * @return Collection<int, WeeklyMuhasabah>
     */
    public function history(): Collection
    {
        return WeeklyMuhasabah::query()->orderByDesc('week_start')->get();
    }

    private function text(?string $value): ?string
    {
        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @param  array<int, ?string>  $values
     * @return list<string> exactly three
     */
    private function resolutions(array $values): array
    {
        $trimmed = array_map(fn (?string $value): string => trim((string) $value), array_values($values));

        return array_slice(array_pad($trimmed, WeeklyMuhasabah::RESOLUTIONS, ''), 0, WeeklyMuhasabah::RESOLUTIONS);
    }
}
