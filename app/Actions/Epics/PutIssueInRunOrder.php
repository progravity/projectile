<?php

namespace App\Actions\Epics;

use App\Models\Change;
use App\Models\Epic;
use App\Models\EpicIssue;
use Illuminate\Validation\ValidationException;

class PutIssueInRunOrder
{
    use ChangesRunOrder;

    /**
     * Put an issue that was left out of the run at the end of the run order.
     */
    public function handle(Epic $epic, string $identifier): EpicIssue
    {
        return $this->whileLocked($epic, function () use ($epic, $identifier): EpicIssue {
            $row = $this->row($epic, $identifier);

            if ($row->position !== null) {
                throw ValidationException::withMessages(['issue' => __('That issue is already in the run order.')]);
            }

            $order = [...$this->orderedIssueIds($epic), $row->issue_id];

            $row->left_out_reason = null;
            $row->position = count($order);
            $row->save();

            $this->saveOrder($epic, $order, 'issue');
            Change::record($epic, __('put :issue back in the run order', ['issue' => $row->issue->identifier()]));

            return $row;
        });
    }
}
