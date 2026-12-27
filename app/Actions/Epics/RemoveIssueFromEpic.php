<?php

namespace App\Actions\Epics;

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
            $this->row($epic, $identifier)->delete();
            $this->saveOrder($epic, $this->orderedIssueIds($epic), 'issue');
        });
    }
}
