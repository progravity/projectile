<?php

namespace App\Actions\Runs;

use App\Actions\Concerns\ValidatesInput;
use App\Enums\RunResult;
use App\Models\EpicIssue;
use App\Models\Run;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EndRun
{
    use LocksRuns;
    use ValidatesInput;

    /**
     * End a run with its result. For an epic's run this is also when it is
     * noted whether any row in the run order was left waiting, which counts
     * towards the epic's health.
     *
     * @param  array<string, mixed>  $input  summary
     */
    public function handle(Run $run, RunResult $result, array $input = []): Run
    {
        if ($result === RunResult::Running) {
            throw ValidationException::withMessages(['result' => __('Choose how the run ended.')]);
        }

        $validated = $this->validate($input, ['summary' => ['sometimes', ...$this->markdownRules()]]);

        DB::transaction(function () use ($run, $result, $validated): void {
            $locked = $this->lockRunning($run->id);
            $locked->fill($validated);
            $locked->result = $result;
            $locked->ended_at = now();
            $locked->left_rows_waiting = $locked->epic?->standing()
                ->contains(fn (EpicIssue $row): bool => $row->isWaiting()) ?? false;
            $locked->save();
        });

        return $run->refresh();
    }
}
