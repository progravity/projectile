<?php

namespace App\Actions\Issues;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Change;
use App\Models\Issue;
use Illuminate\Validation\ValidationException;

class SetIssueLabels
{
    use ValidatesInput;

    /**
     * Replace an issue's labels with the account's labels of these public IDs,
     * at most one from any group.
     *
     * @param  array<array-key, mixed>  $labelIds
     */
    public function handle(Issue $issue, array $labelIds): Issue
    {
        $this->validate(['labels' => $labelIds], ['labels' => ['array'], 'labels.*' => ['string']]);

        $labelIds = array_unique($labelIds);
        $labels = $issue->account->labels()->whereIn('public_id', $labelIds)->get();

        if ($labels->count() !== count($labelIds)) {
            throw ValidationException::withMessages([
                'labels' => __('Choose from the account\'s labels.'),
            ]);
        }

        $group = $labels->pluck('group')->filter()->duplicates()->first();

        if ($group !== null) {
            throw ValidationException::withMessages([
                'labels' => __('An issue can have only one :group label.', ['group' => $group]),
            ]);
        }

        $before = $issue->labels()->get();
        $issue->labels()->sync($labels->modelKeys());

        foreach ($labels->diff($before) as $label) {
            Change::record($issue, __('added the label “:label”', ['label' => $label->name]));
        }

        foreach ($before->diff($labels) as $label) {
            Change::record($issue, __('removed the label “:label”', ['label' => $label->name]));
        }

        return $issue->unsetRelation('labels');
    }
}
