<?php

namespace App\Actions\Issues;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Issue;

class UpdateIssue
{
    use ValidatesInput;

    /**
     * Change the given written parts of an issue.
     *
     * @param  array<string, mixed>  $input  any of title, description, agent_notes
     */
    public function handle(Issue $issue, array $input): Issue
    {
        $issue->update($this->validate($input, [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', ...$this->markdownRules()],
            'agent_notes' => ['sometimes', ...$this->markdownRules()],
        ]));

        return $issue;
    }
}
