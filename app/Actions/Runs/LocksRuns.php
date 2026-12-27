<?php

namespace App\Actions\Runs;

use App\Models\Run;
use Illuminate\Validation\ValidationException;

trait LocksRuns
{
    /**
     * Lock a run for a change it only accepts while it is going. Call this in
     * a transaction.
     */
    protected function lockRunning(int $runId): Run
    {
        $run = Run::query()->whereKey($runId)->lockForUpdate()->firstOrFail();

        if ($run->ended_at !== null) {
            throw ValidationException::withMessages(['run' => __('This run has ended. Start a new run to go on.')]);
        }

        return $run;
    }
}
