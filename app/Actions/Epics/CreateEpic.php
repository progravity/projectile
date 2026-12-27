<?php

namespace App\Actions\Epics;

use App\Actions\Concerns\ValidatesInput;
use App\Contracts\Author;
use App\Enums\EpicStatus;
use App\Models\Epic;
use App\Models\Project;
use Illuminate\Database\Eloquent\Model;

class CreateEpic
{
    use ValidatesEpics;
    use ValidatesInput;

    /**
     * Add a planned epic to a project. Its slug is made from its name.
     *
     * @param  array<string, mixed>  $input  name, summary, and any of outcome, done_means, not_included,
     *                                       after_run, repository, branch, commit_message_form, time_cap_hours
     */
    public function handle(Project $project, Author&Model $author, array $input): Epic
    {
        $validated = $this->validate($input, [
            'name' => ['required', ...$this->epicNameRules()],
            'summary' => ['required', ...$this->oneLineRules()],
            ...$this->epicPartRules(),
        ], $this->oneLineMessages());

        $epic = new Epic($validated);
        $epic->slug = $this->epicSlug($epic->name, $project->id);
        $epic->status = EpicStatus::Planned;
        $epic->account_id = $project->account_id;
        $epic->project()->associate($project);
        $epic->author()->associate($author);
        $epic->save();

        return $epic;
    }
}
