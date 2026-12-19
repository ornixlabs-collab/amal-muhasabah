<?php

namespace App\Services;

use App\Models\MonthlyReflection;
use App\Support\Text;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * The month's niyyah and review notes, one row per month.
 */
class ReflectionService
{
    public const FIELDS = ['niyyah', 'notes'];

    public const TEXT_LIMIT = 2000;

    public function forMonth(CarbonInterface $date): MonthlyReflection
    {
        $month = $date->format('Y-m-01');

        return MonthlyReflection::query()->whereDate('month', $month)->first()
            ?? new MonthlyReflection(['month' => $month]);
    }

    /**
     * @throws ValidationException
     * @throws InvalidArgumentException for a field other than niyyah or notes
     */
    public function save(CarbonInterface $date, string $field, ?string $text): MonthlyReflection
    {
        if (! in_array($field, self::FIELDS, true)) {
            throw new InvalidArgumentException("Unknown reflection field [{$field}].");
        }

        Validator::make([$field => $text], [
            $field => ['nullable', 'string', 'max:'.self::TEXT_LIMIT],
        ], [
            '*.max' => __('goals.errors.too_long'),
        ])->validate();

        $reflection = $this->forMonth($date);
        $reflection->{$field} = Text::orNull($text);
        $reflection->save();

        return $reflection;
    }
}
