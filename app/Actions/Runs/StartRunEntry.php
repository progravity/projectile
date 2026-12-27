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
     * Progress. It is the run's own issue, or one in its epic's run order.
     */
    public function handle(Run $run, string $identifier): RunEntry
    {
        return DB::transaction(function () use ($run, $identifier): RunEntry {
            $run = $this->lockRunning($run->id);
            $issue = $run->project->issues()->identifiedBy(trim($identifier))->first();

            if ($issue === null || ! $this->covers($run, $issue)) {
                throw ValidationException::withMessages(['issue' => __('That issue is not part of this run.')]);
            }

            if ($run->entries()->whereBelongsTo($issue)->exists()) {
                throw ValidationException::withMessages(['issue' => __('This run already has an entry for that issue.')]);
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

    private function covers(Run $run, Issue $issue): bool
    {
        return $run->epic === null
            ? $run->issue_id === $issue->id
            : $run->epic->runOrder()->whereBelongsTo($issue)->exists();
    }
}
