<?php

namespace App\Actions\FollowUps;

use App\Actions\Concerns\ValidatesInput;
use App\Contracts\Author;
use App\Models\FollowUp;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Run;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class AddFollowUp
{
    use ValidatesInput;

    /**
     * Leave something for a person to decide or do, with the run and the issue
     * it came from, if any.
     *
     * @param  array<string, mixed>  $input  text
     */
    public function handle(Project $project, Author&Model $author, array $input, ?Run $run = null, ?Issue $issue = null): FollowUp
    {
        $followUp = new FollowUp($this->validate($input, [
            'text' => ['required', 'string', 'max:5000'],
        ]));

        foreach (['run' => $run, 'issue' => $issue] as $name => $origin) {
            if ($origin !== null && $origin->project_id !== $project->id) {
                throw ValidationException::withMessages([$name => __('That :what is in another project.', ['what' => $name])]);
            }
        }

        $followUp->account_id = $project->account_id;
        $followUp->project()->associate($project);
        $followUp->run()->associate($run);
        $followUp->issue()->associate($issue);
        $followUp->author()->associate($author);
        $followUp->save();

        return $followUp;
    }
}
