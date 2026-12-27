<?php

namespace App\Actions\Issues;

use App\Models\Change;
use App\Models\EpicIssue;
use App\Models\Issue;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddIssueNeed
{
    /**
     * Record that an issue needs another of its project's issues, by
     * identifier, finished first.
     */
    public function handle(Issue $issue, string $identifier): Issue
    {
        $needed = $issue->project->issues()->identifiedBy(trim($identifier))->first();

        if ($needed === null) {
            throw $this->refuse(__('There is no such issue in this project.'));
        }

        if ($needed->is($issue)) {
            throw $this->refuse(__('An issue cannot need itself.'));
        }

        DB::transaction(function () use ($issue, $needed): void {
            // One change to the project's needs at a time, or two could close a loop between them.
            Project::query()->whereKey($issue->project_id)->lockForUpdate()->firstOrFail();

            if ($this->leadsTo($needed, $issue)) {
                throw $this->refuse(__(':needed already needs :issue, directly or through other issues.', [
                    'needed' => $needed->setRelation('project', $issue->project)->identifier(),
                    'issue' => $issue->identifier(),
                ]));
            }

            if ($this->runsBefore($issue, $needed)) {
                throw $this->refuse(__(':issue comes before :needed in the run order. Move it after :needed first.', [
                    'issue' => $issue->identifier(),
                    'needed' => $needed->setRelation('project', $issue->project)->identifier(),
                ]));
            }

            if ($issue->needs()->syncWithoutDetaching([$needed->id])['attached'] !== []) {
                Change::record($issue, __('added a need for :issue', ['issue' => $needed->identifier()]));
            }
        });

        return $issue->unsetRelation('needs');
    }

    /**
     * Whether following needs from one issue reaches the other.
     */
    private function leadsTo(Issue $from, Issue $to): bool
    {
        $seen = [];
        $next = [$from->id];

        while ($next !== []) {
            if (in_array($to->id, $next, true)) {
                return true;
            }

            $seen = [...$seen, ...$next];
            $next = array_values(array_diff(
                DB::table('issue_needs')->whereIn('issue_id', $next)->distinct()->pluck('needed_issue_id')
                    ->map(fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)->all(),
                $seen,
            ));
        }

        return false;
    }

    /**
     * Whether both issues are in one epic's run order, with the first ahead.
     */
    private function runsBefore(Issue $first, Issue $second): bool
    {
        $rows = EpicIssue::query()->whereIn('issue_id', [$first->id, $second->id])
            ->whereNotNull('position')->get()->keyBy('issue_id');
        $row = $rows->get($first->id);
        $other = $rows->get($second->id);

        return $row !== null && $other !== null
            && $row->epic_id === $other->epic_id
            && $row->position < $other->position;
    }

    private function refuse(string $message): ValidationException
    {
        return ValidationException::withMessages(['needs' => $message]);
    }
}
