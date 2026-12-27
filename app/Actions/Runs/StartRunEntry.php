<?php

namespace App\Actions\Runs;

use App\Actions\Issues\ChangeIssueStatus;
use App\Enums\StatusKind;
use App\Models\Issue;
use App\Models\Run;
use App\Models\RunEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StartRunEntry
{
    use LocksRuns;

    public function __construct(private ChangeIssueStatus $changeStatus) {}

    /**
     * Start work on an issue in a run, by identifier, and move the issue to In
     * Progress. A run on an epic may only start the next issue in the run
     * order. A run on a single issue may only start that one, once it is ready
     * and what it needs is finished.
     */
    public function handle(Run $run, string $identifier): RunEntry
    {
        return DB::transaction(function () use ($run, $identifier): RunEntry {
            $run = $this->lockRunning($run->id);
            $issue = $run->project->issues()->identifiedBy(trim($identifier))->first();

            if ($issue === null || ! $this->covers($run, $issue)) {
                throw $this->refuse($run->epic === null
                    ? __('That issue is not part of this run. Start a run on it instead.')
                    : __('That issue is not part of this run. Only issues in the run order are.'));
            }

            if ($run->entries()->whereBelongsTo($issue)->exists()) {
                throw $this->refuse(__('This run already has an entry for that issue. Start a new run to work on it again.'));
            }

            $obstacle = $this->obstacle($run, $issue);

            if ($obstacle !== null) {
                throw $this->refuse($obstacle);
            }

            $entry = new RunEntry;
            $entry->account_id = $run->account_id;
            $entry->run()->associate($run);
            $entry->issue()->associate($issue);
            $entry->save();

            $this->changeStatus->handle($issue, StatusKind::InProgress);

            return $entry->refresh();
        });
    }

    private function obstacle(Run $run, Issue $issue): ?string
    {
        if ($run->epic === null) {
            $obstacle = $issue->obstacle();

            return $obstacle === null ? null : "{$obstacle}.";
        }

        $next = $run->epic->nextIssue();

        if ($next === null) {
            return $run->epic->whyNoneIsNext();
        }

        if ($next->is($issue)) {
            return null;
        }

        return __(':issue is not next in the run order. Start :next instead.', [
            'issue' => $issue->identifier(), 'next' => $next->identifier(),
        ]);
    }

    private function refuse(string $message): ValidationException
    {
        return ValidationException::withMessages(['issue' => $message]);
    }

    private function covers(Run $run, Issue $issue): bool
    {
        return $run->epic === null
            ? $run->issue_id === $issue->id
            : $run->epic->runOrder()->whereBelongsTo($issue)->exists();
    }
}
