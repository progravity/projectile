<?php

namespace App\Actions\Epics;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Milestone;
use Illuminate\Validation\Rule;

class RenameMilestone
{
    use ValidatesInput;

    /**
     * @param  array<string, mixed>  $input  name
     */
    public function handle(Milestone $milestone, array $input): Milestone
    {
        $milestone->update($this->validate($input, [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique(Milestone::class)->where('epic_id', $milestone->epic_id)->ignore($milestone),
            ],
        ]));

        return $milestone;
    }
}
