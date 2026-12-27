<?php

namespace App\Actions\Issues;

use App\Models\Issue;
use App\Models\Label;
use Illuminate\Validation\ValidationException;

class ChangeIssueLabels
{
    public function __construct(private SetIssueLabels $setLabels) {}

    /**
     * Add and remove labels of the account by public ID, and keep the issue's
     * others. An added label takes the place of the one from its group.
     *
     * @param  list<string>  $add
     * @param  list<string>  $remove
     */
    public function handle(Issue $issue, array $add, array $remove): Issue
    {
        $named = $issue->account->labels()->whereIn('public_id', [...$add, ...$remove])->get();

        if (array_diff($remove, $named->pluck('public_id')->all()) !== []) {
            throw ValidationException::withMessages([
                'labels' => __('Choose from the account\'s labels.'),
            ]);
        }

        $groups = $named->whereIn('public_id', $add)->pluck('group')->filter()->all();
        $kept = $issue->labels()->get()
            ->reject(fn (Label $label): bool => in_array($label->public_id, $remove, true) || in_array($label->group, $groups, true))
            ->pluck('public_id')->all();

        return $this->setLabels->handle($issue, [...$kept, ...$add]);
    }
}
