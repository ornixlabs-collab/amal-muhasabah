<?php

namespace App\Services;

use App\Enums\AmalCategory;
use App\Models\Achievement;
use App\Support\Text;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AchievementService
{
    public const TITLE_LIMIT = 120;

    public const TEXT_LIMIT = 2000;

    /**
     * @return Collection<int, Achievement> newest first
     */
    public function log(): Collection
    {
        return Achievement::query()->orderByDesc('date')->orderByDesc('id')->get();
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function save(?Achievement $achievement, array $input): Achievement
    {
        $input['title'] = Text::orNull($input['title'] ?? null);

        $data = Validator::make($input, [
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.Date::today()->toDateString()],
            'title' => ['required', 'string', 'max:'.self::TITLE_LIMIT],
            'category' => ['nullable', Rule::enum(AmalCategory::class)],
            'lesson' => ['nullable', 'string', 'max:'.self::TEXT_LIMIT],
        ], [
            'title.required' => __('achievements.errors.title'),
            '*.max' => __('achievements.errors.too_long'),
            'date.before_or_equal' => __('achievements.errors.future'),
            'date.*' => __('achievements.errors.date'),
            'category.*' => __('achievements.errors.category'),
        ])->validate();

        $achievement ??= new Achievement;

        $achievement->fill([
            'date' => $data['date'],
            'title' => $data['title'],
            'category' => $data['category'] ?? null,
            'lesson' => Text::orNull($data['lesson'] ?? null),
        ])->save();

        return $achievement;
    }

    public function delete(Achievement $achievement): void
    {
        $achievement->delete();
    }
}
