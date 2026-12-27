<?php

namespace App\Actions\Epics;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Epic;
use App\Models\Milestone;
use Illuminate\Validation\Rule;

class AddMilestone
{
    use ValidatesInput;

    /**
     * @param  array<string, mixed>  $input  name, and optionally description
     */
    public function handle(Epic $epic, array $input): Milestone
    {
        $milestone = $epic->milestones()->make($this->validate($input, [
            'name' => ['required', 'string', 'max:100', Rule::unique(Milestone::class)->where('epic_id', $epic->id)],
            'description' => $this->markdownRules(),
        ]));
        $milestone->account_id = $epic->account_id;
        $milestone->save();

        return $milestone;
    }
}
