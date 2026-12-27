<?php

namespace App\Actions\Issues;

use App\Actions\Concerns\ValidatesInput;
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

        $issue->labels()->sync($labels->modelKeys());

        return $issue->unsetRelation('labels');
    }
}
