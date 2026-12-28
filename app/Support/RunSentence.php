<?php

namespace App\Support;

use App\Enums\RunOutcome;
use App\Enums\RunResult;
use App\Models\Run;
use App\Models\RunEntry;
use Illuminate\Support\Arr;

/**
 * How a run went, in one sentence, such as "It closed 5 issues and left 1 for
 * review." Needs the run's entries loaded.
 */
class RunSentence
{
    public static function for(Run $run): string
    {
        $done = self::whatItDid($run);

        if ($done === '') {
            return match ($run->result) {
                RunResult::Running => __('It is still running, and has not finished with an issue yet.'),
                RunResult::Finished => __('It finished without working on an issue.'),
                RunResult::ReachedTimeCap => __('It reached its time cap without working on an issue.'),
                RunResult::Stopped => __('It stopped without working on an issue.'),
            };
        }

        return match ($run->result) {
            RunResult::Running => __('It :did so far, and is still running.', ['did' => $done]),
            RunResult::Finished => __('It :did.', ['did' => $done]),
            RunResult::ReachedTimeCap => __('It :did, then reached its time cap.', ['did' => $done]),
            RunResult::Stopped => __('It :did, then stopped early.', ['did' => $done]),
        };
    }

    /**
     * Each outcome with its number of issues. Only the first number says what
     * it counts. An issue that a run is still working on is not in it.
     */
    private static function whatItDid(Run $run): string
    {
        $counts = $run->entries->countBy(fn (RunEntry $entry): string => $entry->outcome->value ?? '');
        $parts = [];

        foreach ([...array_column(RunOutcome::cases(), 'value'), ''] as $outcome) {
            $count = $counts->get($outcome, 0);

            if ($count === 0 || ($outcome === '' && $run->result === RunResult::Running)) {
                continue;
            }

            $issues = $parts === [] ? trans_choice(':count issue|:count issues', $count) : (string) $count;
            $parts[] = match (RunOutcome::tryFrom($outcome)) {
                RunOutcome::Closed => __('closed :issues', ['issues' => $issues]),
                RunOutcome::NeedsReview => __('left :issues for review', ['issues' => $issues]),
                RunOutcome::SetAside => __('set :issues aside', ['issues' => $issues]),
                RunOutcome::Stopped => __('was blocked on :issues', ['issues' => $issues]),
                null => __('left :issues unfinished', ['issues' => $issues]),
            };
        }

        return Arr::join($parts, ', ', __(' and '));
    }
}
