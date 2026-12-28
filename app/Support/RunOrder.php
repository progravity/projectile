<?php

namespace App\Support;

use App\Models\Epic;
use App\Models\EpicIssue;
use App\Models\Issue;
use Illuminate\Support\Collection;

/**
 * An epic's run order as its page shows it.
 */
readonly class RunOrder
{
    /**
     * @param  Collection<int, EpicIssue>  $rows
     */
    private function __construct(
        public Collection $rows,
        public ?Issue $next,
        public Progress $progress,
        public int $waiting,
    ) {}

    public static function of(Epic $epic): self
    {
        $rows = $epic->standing()->toBase();

        return new self(
            $rows,
            $epic->nextIssue(),
            Progress::of($rows),
            $rows->filter(fn (EpicIssue $row): bool => $row->issue->isInReview())->count(),
        );
    }

    /**
     * Whether a run still has something to work on, now or once it is ready.
     * A run goes past an issue that is in progress or in review.
     */
    public function hasMoreToRun(): bool
    {
        return $this->rows->contains(fn (EpicIssue $row): bool => $row->issue->isToCome());
    }

    /**
     * The rows in order, with each stretch of finished ones together and every
     * other row on its own.
     *
     * @return Collection<int, Collection<int, EpicIssue>>
     */
    public function stretches(): Collection
    {
        return $this->rows
            ->chunkWhile(fn (EpicIssue $row, int $key, Collection $stretch): bool => $row->issue->isDone()
                && $stretch->last()?->issue->isDone() === true)
            ->map(fn (Collection $stretch): Collection => $stretch->values())->values();
    }

    /**
     * The place of the last finished row, or 0. The line of the path is solid
     * until there.
     */
    public function lastFinishedPlace(): int
    {
        return $this->rows->last(fn (EpicIssue $row): bool => $row->issue->isDone())->position ?? 0;
    }

    /**
     * Which of the four ways a row stands on the path: canceled, waiting on
     * the user, current or upcoming.
     */
    public function stateOf(EpicIssue $row): string
    {
        return match (true) {
            $row->issue->isCanceled() => 'canceled',
            $row->issue->isInReview() => 'waiting',
            $row->issue->isInProgress(), $this->isNext($row) => 'current',
            default => 'upcoming',
        };
    }

    public function isNext(EpicIssue $row): bool
    {
        return $this->next?->is($row->issue) === true;
    }
}
