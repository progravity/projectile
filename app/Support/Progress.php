<?php

namespace App\Support;

use App\Models\EpicIssue;
use Illuminate\Support\Collection;

/**
 * How far along some of an epic's issues are. This is the only place that
 * counts it. A Done issue is finished, and a canceled one is not in the total.
 * An issue in review is not finished, even when its checks passed and one that
 * needs it can go ahead. Issue::isFinished() decides that.
 */
readonly class Progress
{
    private function __construct(public int $finished, public int $total) {}

    /**
     * @param  Collection<int, EpicIssue>  $rows  with the status of each issue loaded
     */
    public static function of(Collection $rows): self
    {
        return new self(
            $rows->filter(fn (EpicIssue $row): bool => $row->issue->isDone())->count(),
            $rows->reject(fn (EpicIssue $row): bool => $row->issue->isCanceled())->count(),
        );
    }

    /**
     * How many issues are left to go.
     */
    public function left(): int
    {
        return $this->total - $this->finished;
    }

    public function isComplete(): bool
    {
        return $this->total > 0 && $this->left() === 0;
    }
}
