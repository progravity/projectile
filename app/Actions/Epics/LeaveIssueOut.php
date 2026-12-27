<?php

namespace App\Actions\Epics;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Change;
use App\Models\Epic;
use App\Models\EpicIssue;

class LeaveIssueOut
{
    use ChangesRunOrder;
    use ValidatesInput;

    /**
     * Leave an issue in the epic out of the run, or change the reason for one
     * that already is.
     *
     * @param  array<string, mixed>  $input  reason
     */
    public function handle(Epic $epic, string $identifier, array $input): EpicIssue
    {
        $validated = $this->validate($input, [
            'reason' => ['required', ...$this->oneLineRules()],
        ], $this->oneLineMessages());

        return $this->whileLocked($epic, function () use ($epic, $identifier, $validated): EpicIssue {
            $row = $this->row($epic, $identifier);
            $row->position = null;
            $row->left_out_reason = $validated['reason'];
            $row->save();

            $this->saveOrder($epic, $this->orderedIssueIds($epic), 'issue');
            Change::record($epic, __('left :issue out of the run: :reason', ['issue' => $row->issue->identifier(), 'reason' => $validated['reason']]));

            return $row;
        });
    }
}
