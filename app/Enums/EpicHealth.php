<?php

namespace App\Enums;

/**
 * How an epic's latest run went.
 */
enum EpicHealth: string
{
    case OnTrack = 'on_track';
    case AtRisk = 'at_risk';
    case OffTrack = 'off_track';

    public function label(): string
    {
        return match ($this) {
            self::OnTrack => __('On track'),
            self::AtRisk => __('At risk'),
            self::OffTrack => __('Off track'),
        };
    }

    /**
     * Whether something in it needs a person.
     */
    public function needsAttention(): bool
    {
        return $this !== self::OnTrack;
    }
}
