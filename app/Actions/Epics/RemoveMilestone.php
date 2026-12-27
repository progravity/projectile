<?php

namespace App\Actions\Epics;

use App\Models\EpicIssue;
use App\Models\Milestone;
use Illuminate\Support\Facades\DB;

class RemoveMilestone
{
    /**
     * Remove a milestone from its epic. Its issues stay, in no milestone.
     */
    public function handle(Milestone $milestone): void
    {
        DB::transaction(function () use ($milestone): void {
            EpicIssue::query()->where('milestone_id', $milestone->id)->toBase()->update(['milestone_id' => null]);
            $milestone->delete();
        });
    }
}
