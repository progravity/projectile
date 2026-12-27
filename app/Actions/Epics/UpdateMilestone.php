<?php

namespace App\Actions\Epics;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Milestone;
use Illuminate\Validation\Rule;

class UpdateMilestone
{
    use ValidatesInput;

    /**
     * Change the given fields.
     *
     * @param  array<string, mixed>  $input  any of name, description
     */
    public function handle(Milestone $milestone, array $input): Milestone
    {
        $milestone->update($this->validate($input, [
            'name' => [
                'sometimes', 'required', 'string', 'max:100',
                Rule::unique(Milestone::class)->where('epic_id', $milestone->epic_id)->ignore($milestone),
            ],
            'description' => ['sometimes', ...$this->markdownRules()],
        ]));

        return $milestone;
    }
}
