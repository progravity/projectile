<?php

namespace App\Actions\Epics;

use App\Models\Epic;
use App\Models\EpicIssue;
use App\Models\Issue;
use App\Models\Project;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

trait ChangesRunOrder
{
    /**
     * Make a change to an epic's issues while holding the lock AddIssueNeed
     * also takes, so the order and the needs cannot change at the same time.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $change
     * @return TResult
     */
    protected function whileLocked(Epic $epic, Closure $change): mixed
    {
        return DB::transaction(function () use ($epic, $change): mixed {
            Project::query()->whereKey($epic->project_id)->lockForUpdate()->firstOrFail();

            return $change();
        });
    }

    /**
     * An epic's row for the issue with this identifier.
     */
    protected function row(Epic $epic, string $identifier): EpicIssue
    {
        return $epic->epicIssues()
            ->whereHas('issue', fn (Builder $issue) => $issue->identifiedBy(trim($identifier)))
            ->first() ?? throw ValidationException::withMessages([
                'issue' => __('There is no such issue in this epic.'),
            ]);
    }

    /**
     * @return array<int, int>
     */
    protected function orderedIssueIds(Epic $epic): array
    {
        return $epic->runOrder()->pluck('issue_id')->all();
    }

    /**
     * Number the run order in this order from 1, unless it puts an issue ahead
     * of one it needs.
     *
     * @param  array<int, int>  $issueIds
     */
    protected function saveOrder(Epic $epic, array $issueIds, string $field): void
    {
        $issueIds = array_values($issueIds);
        $places = array_flip($issueIds);

        $broken = DB::table('issue_need')
            ->whereIn('issue_id', $issueIds)->whereIn('needed_issue_id', $issueIds)
            ->orderBy('issue_id')->orderBy('needed_issue_id')
            ->get()
            ->first(fn (object $need): bool => $places[$need->issue_id] < $places[$need->needed_issue_id]);

        if ($broken !== null) {
            throw ValidationException::withMessages([
                $field => __(':issue needs :needed, so :needed must come first in the run order.', [
                    'issue' => Issue::query()->whereKey($broken->issue_id)->sole()->identifier(),
                    'needed' => Issue::query()->whereKey($broken->needed_issue_id)->sole()->identifier(),
                ]),
            ]);
        }

        $moved = $epic->epicIssues()->whereIn('issue_id', $issueIds)->get()
            ->reject(fn (EpicIssue $row): bool => $row->position === $places[$row->issue_id] + 1);

        // No two rows may share a position, even in between, so every row that moves lets go of its own first.
        $epic->epicIssues()->whereKey($moved->modelKeys())->update(['position' => null]);

        foreach ($moved as $row) {
            $row->position = $places[$row->issue_id] + 1;
            $row->save();
        }

        $epic->unsetRelation('runOrder')->unsetRelation('leftOut');
    }
}
