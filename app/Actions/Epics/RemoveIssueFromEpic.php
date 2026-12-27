<?php

namespace App\Actions\Epics;

use App\Models\Change;
use App\Models\Epic;

class RemoveIssueFromEpic
{
    use ChangesRunOrder;

    /**
     * Take an issue out of an epic altogether. The issue itself stays.
     */
    public function handle(Epic $epic, string $identifier): void
    {
        $this->whileLocked($epic, function () use ($epic, $identifier): void {
            $row = $this->row($epic, $identifier);
            $row->delete();
            $this->saveOrder($epic, $this->orderedIssueIds($epic), 'issue');
            Change::record($epic, __('removed :issue from the epic', ['issue' => $row->issue->identifier()]));
        });
    }
}
