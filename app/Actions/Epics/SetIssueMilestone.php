<?php

namespace App\Actions\Epics;

use App\Models\Epic;
use App\Models\EpicIssue;
use Illuminate\Validation\ValidationException;

class SetIssueMilestone
{
    use ChangesRunOrder;

    /**
     * Put an issue in one of its epic's milestones, by public ID, or in none.
     */
    public function handle(Epic $epic, string $identifier, ?string $milestoneId): EpicIssue
    {
        $row = $this->row($epic, $identifier);
        $milestone = null;

        if ($milestoneId !== null) {
            $milestone = $epic->milestones()->where('public_id', $milestoneId)->first()
                ?? throw ValidationException::withMessages(['milestone' => __('Choose one of the epic\'s milestones.')]);
        }

        $row->milestone()->associate($milestone);
        $row->save();

        return $row;
    }
}
