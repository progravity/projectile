<?php

namespace App\Actions\Epics;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Change;
use App\Models\Epic;
use App\Models\EpicIssue;
use Illuminate\Validation\ValidationException;

class AddIssueToEpic
{
    use ChangesRunOrder;
    use ValidatesInput;

    /**
     * Put one of the project's issues, by identifier, at the end of an epic's
     * run order.
     *
     * @param  array<string, mixed>  $input  delivers
     */
    public function handle(Epic $epic, string $identifier, array $input = []): EpicIssue
    {
        $validated = $this->validate($input, [
            'delivers' => ['nullable', ...$this->oneLineRules()],
        ], $this->oneLineMessages());

        return $this->whileLocked($epic, function () use ($epic, $identifier, $validated): EpicIssue {
            $issue = $epic->project->issues()->identifiedBy(trim($identifier))->first()
                ?? throw ValidationException::withMessages(['issue' => __('There is no such issue in this project.')]);

            $current = $issue->epicIssue;

            if ($current !== null) {
                throw ValidationException::withMessages(['issue' => __(':issue is already in the epic :epic.', [
                    'issue' => $issue->identifier(),
                    'epic' => $current->epic->name,
                ])]);
            }

            $order = [...$this->orderedIssueIds($epic), $issue->id];

            $row = $epic->epicIssues()->make($validated);
            $row->account_id = $epic->account_id;
            $row->issue()->associate($issue);
            $row->position = count($order);
            $row->save();

            $this->saveOrder($epic, $order, 'issue');
            Change::record($epic, __('added :issue to the run order', ['issue' => $row->issue->identifier()]));

            return $row;
        });
    }
}
