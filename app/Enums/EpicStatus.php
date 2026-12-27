<?php

namespace App\Enums;

enum EpicStatus: string
{
    case Planned = 'planned';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Canceled = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::Planned => __('Planned'),
            self::InProgress => __('In Progress'),
            self::Completed => __('Completed'),
            self::Canceled => __('Canceled'),
        };
    }
}
