<?php

namespace App\Actions\Runs;

use App\Actions\Concerns\ValidatesInput;
use App\Enums\RunResult;
use App\Models\EpicIssue;
use App\Models\Integration;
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
     * towards the epic's health. An integration must have written Pick up here
     * for the project since its run started.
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

            if ($locked->author instanceof Integration && $locked->pick_up_written_at === null) {
                throw ValidationException::withMessages(['run' => __('Write Pick up here for :project before ending this run.', [
                    'project' => $locked->project->prefix,
                ])]);
            }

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
