<?php

namespace App\Enums;

enum GoalStatus: string
{
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case Done = 'done';
    case Paused = 'paused';

    public function label(): string
    {
        return __("goals.status.{$this->value}");
    }

    /**
     * @return list<string> labels in case order, for a select
     */
    public static function labels(): array
    {
        return array_map(fn (self $status): string => $status->label(), self::cases());
    }
}
