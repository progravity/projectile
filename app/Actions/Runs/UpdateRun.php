<?php

namespace App\Actions\Runs;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Run;

class UpdateRun
{
    use ValidatesInput;
    use ValidatesRuns;

    /**
     * Fill in or correct the given facts of a run.
     *
     * @param  array<string, mixed>  $input  any of model, effort, starting_commit, time_cap_hours, summary
     */
    public function handle(Run $run, array $input): Run
    {
        $run->update($this->validate($input, [
            'model' => ['sometimes', 'required', ...$this->modelRules()],
            ...array_map(fn (array $rules): array => ['sometimes', ...$rules], $this->runFactRules()),
        ]));

        return $run;
    }
}
