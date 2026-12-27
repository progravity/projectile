<?php

namespace App\Actions\Epics;

use App\Models\Milestone;

class RemoveMilestone
{
    /**
     * Remove a milestone from its epic. Its issues stay, in no milestone.
     */
    public function handle(Milestone $milestone): void
    {
        $milestone->delete();
    }
}
