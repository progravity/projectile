<?php

namespace App\Actions\Runs;

use App\Actions\Concerns\ValidatesInput;
use App\Models\RunEntry;

class UpdateRunEntry
{
    use ValidatesInput;
    use ValidatesRuns;

    /**
     * Fill in the given written parts of an entry, before or after its outcome.
     *
     * @param  array<string, mixed>  $input  any of deviations, noticed, deploy_notes, draft_copy
     */
    public function handle(RunEntry $entry, array $input): RunEntry
    {
        $entry->update($this->validate($input, $this->entryPartRules()));

        return $entry;
    }
}
