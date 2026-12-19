<?php

namespace App\Services;

use App\Enums\AmalCategory;
use App\Enums\GoalStatus;
use App\Models\Goal;
use App\Support\Text;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GoalService
{
    public const TITLE_LIMIT = 120;

    public const TEXT_LIMIT = 2000;

    /** Running goals first, then waiting, paused and done; each by start date. */
    private const STATUS_ORDER = [GoalStatus::InProgress, GoalStatus::NotStarted, GoalStatus::Paused, GoalStatus::Done];

    /**
     * @return Collection<int, Goal>
     */
    public function all(): Collection
    {
        return Goal::query()
            ->orderBy('start_date')
            ->orderBy('id')
            ->get()
            ->sortBy(fn (Goal $goal): int => array_search($goal->status, self::STATUS_ORDER, true), SORT_REGULAR)
            ->values();
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function save(?Goal $goal, array $input): Goal
    {
        $input['title'] = Text::orNull($input['title'] ?? null);

        $data = Validator::make($input, [
            'title' => ['required', 'string', 'max:'.self::TITLE_LIMIT],
            'category' => ['nullable', Rule::enum(AmalCategory::class)],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'status' => ['required', Rule::enum(GoalStatus::class)],
            'progress' => ['required', 'integer', 'between:0,'.Goal::MAX_PROGRESS],
            'plan' => ['nullable', 'string', 'max:'.self::TEXT_LIMIT],
            'obstacles' => ['nullable', 'string', 'max:'.self::TEXT_LIMIT],
        ], [
            'title.required' => __('goals.errors.title'),
            '*.max' => __('goals.errors.too_long'),
            'end_date.after_or_equal' => __('goals.errors.end_before_start'),
            '*.date_format' => __('goals.errors.date'),
            'start_date.required' => __('goals.errors.date'),
            'progress.*' => __('goals.errors.progress'),
            'status.*' => __('goals.errors.status'),
            'category.*' => __('goals.errors.category'),
        ])->validate();

        $status = GoalStatus::from($data['status']);
        $goal ??= new Goal;

        $goal->fill([
            'title' => $data['title'],
            'category' => $data['category'] ?? null,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?? null,
            'status' => $status,
            'progress' => $status === GoalStatus::Done ? Goal::MAX_PROGRESS : (int) $data['progress'],
            'plan' => Text::orNull($data['plan'] ?? null),
            'obstacles' => Text::orNull($data['obstacles'] ?? null),
        ])->save();

        return $goal;
    }

    public function delete(Goal $goal): void
    {
        $goal->delete();
    }
}
