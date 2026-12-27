<?php

namespace App\Actions\Runs;

use App\Actions\Concerns\ValidatesInput;
use App\Actions\Issues\ChangeIssueStatus;
use App\Enums\RunOutcome;
use App\Models\RunEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RecordRunOutcome
{
    use LocksRuns;
    use ValidatesInput;
    use ValidatesRuns;

    public function __construct(private ChangeIssueStatus $changeStatus) {}

    /**
     * End work on an issue with an outcome, which sets the issue's status.
     * Recording again while the run is going replaces the outcome, commit,
     * checks, question and note, and only the written parts that are given.
     *
     * @param  array<string, mixed>  $input  commit, checks_passed, question, note, and any of deviations,
     *                                       noticed, deploy_notes, draft_copy
     */
    public function handle(RunEntry $entry, RunOutcome $outcome, array $input = []): RunEntry
    {
        $facts = ['commit' => null, 'checks_passed' => null, 'question' => null, 'note' => null];

        $validated = $this->validate([...$facts, ...$input], [
            'commit' => ['nullable', 'string', 'max:64'],
            'checks_passed' => ['nullable', 'boolean'],
            'question' => [Rule::requiredIf($outcome === RunOutcome::NeedsReview), 'nullable', 'string', 'max:5000'],
            'note' => ['nullable', 'string', 'max:5000'],
            ...$this->entryPartRules(),
        ]);

        return DB::transaction(function () use ($entry, $outcome, $validated): RunEntry {
            $this->lockRunning($entry->run_id);

            $entry->fill($validated);
            $entry->outcome = $outcome;
            $entry->save();

            $this->changeStatus->handle($entry->issue, $outcome->issueStatus());

            return $entry;
        });
    }
}
