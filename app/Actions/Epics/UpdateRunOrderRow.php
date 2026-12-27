<?php

namespace App\Actions\Epics;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Change;
use App\Models\Epic;
use App\Models\EpicIssue;

class UpdateRunOrderRow
{
    use ChangesRunOrder;
    use ValidatesInput;

    /**
     * Say what an issue in the epic delivers, in one line.
     *
     * @param  array<string, mixed>  $input  delivers
     */
    public function handle(Epic $epic, string $identifier, array $input): EpicIssue
    {
        $validated = $this->validate($input, [
            'delivers' => ['present', 'nullable', ...$this->oneLineRules()],
        ], $this->oneLineMessages());

        $row = $this->row($epic, $identifier);
        $row->update($validated);

        if ($row->wasChanged('delivers')) {
            Change::record($epic, __('changed what :issue delivers', ['issue' => $row->issue->identifier()]));
        }

        return $row;
    }
}
