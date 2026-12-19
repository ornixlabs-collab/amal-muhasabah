<?php

namespace App\Enums;

/**
 * Daily: every day. Weekly: once per week, on any day. Days: only on the
 * weekdays listed in schedule_days (0 = Sunday … 6 = Saturday).
 */
enum AmalSchedule: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Days = 'days';

    public function label(): string
    {
        return __("amal.schedules.{$this->value}");
    }
}
