<?php

namespace App\Enums;

/**
 * How a run left one issue.
 */
enum RunOutcome: string
{
    case Closed = 'closed';
    case NeedsReview = 'needs_review';
    case SetAside = 'set_aside';
    case Stopped = 'stopped';

    public function label(): string
    {
        return match ($this) {
            self::Closed => __('Closed'),
            self::NeedsReview => __('Needs review'),
            self::SetAside => __('Set aside'),
            self::Stopped => __('Stopped'),
        };
    }

    /**
     * The status an issue gets when a run records this outcome.
     */
    public function issueStatus(): StatusKind
    {
        return match ($this) {
            self::Closed => StatusKind::Done,
            self::NeedsReview => StatusKind::InReview,
            self::SetAside, self::Stopped => StatusKind::InProgress,
        };
    }

    /**
     * What an entry's note holds for this outcome.
     */
    public function noteLabel(): string
    {
        return match ($this) {
            self::SetAside => __('Side branch'),
            self::Stopped => __('Blocked by'),
            self::Closed, self::NeedsReview => __('Note'),
        };
    }
}
