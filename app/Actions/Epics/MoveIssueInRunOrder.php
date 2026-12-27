<?php

namespace App\Actions\Epics;

use App\Models\Change;
use App\Models\Epic;
use App\Models\EpicIssue;
use Illuminate\Validation\ValidationException;

class MoveIssueInRunOrder
{
    use ChangesRunOrder;

    /**
     * Move an issue to a position in the run order, counted from 1. The issues
     * between its old place and its new one shift by one.
     */
    public function handle(Epic $epic, string $identifier, int $position): EpicIssue
    {
        return $this->whileLocked($epic, function () use ($epic, $identifier, $position): EpicIssue {
            $row = $this->row($epic, $identifier);
            $order = $this->orderedIssueIds($epic);

            if ($row->position === null) {
                throw ValidationException::withMessages(['position' => __('That issue is left out of the run.')]);
            }

            if ($position < 1 || $position > count($order)) {
                throw ValidationException::withMessages([
                    'position' => __('Choose a position from 1 to :last.', ['last' => count($order)]),
                ]);
            }

            $order = array_values(array_diff($order, [$row->issue_id]));
            array_splice($order, $position - 1, 0, [$row->issue_id]);

            $this->saveOrder($epic, $order, 'position');

            if ($row->position !== $position) {
                Change::record($epic, __('moved :issue from place :old to :new', [
                    'issue' => $row->issue->identifier(), 'old' => $row->position, 'new' => $position,
                ]));
            }

            return $row->refresh();
        });
    }
}
