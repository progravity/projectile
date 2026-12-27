<?php

namespace App\Enums;

enum RunResult: string
{
    case Running = 'running';
    case Finished = 'finished';
    case ReachedTimeCap = 'reached_time_cap';
    case Stopped = 'stopped';

    public function label(): string
    {
        return match ($this) {
            self::Running => __('Running'),
            self::Finished => __('Finished'),
            self::ReachedTimeCap => __('Reached the time cap'),
            self::Stopped => __('Stopped'),
        };
    }
}
