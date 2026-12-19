<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\MonthlyReflectionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The month's niyyah (written at its start) and review notes (at its end).
 * `month` is the first day of the month.
 *
 * @property int $id
 * @property CarbonImmutable $month
 * @property ?string $niyyah
 * @property ?string $notes
 */
class MonthlyReflection extends Model
{
    /** @use HasFactory<MonthlyReflectionFactory> */
    use HasFactory;

    protected $fillable = ['month', 'niyyah', 'notes'];

    protected function casts(): array
    {
        return ['month' => 'immutable_date'];
    }
}
