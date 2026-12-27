<?php

namespace App\Actions\Issues;

use App\Actions\Concerns\ValidatesInput;
use App\Contracts\Author;
use App\Enums\StatusKind;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\Label;
use App\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateIssue
{
    use ValidatesInput;

    public function __construct(private SetIssueLabels $setLabels) {}

    /**
     * File an issue in the project's backlog, with the project's next number.
     * One a Builder files is labeled Found.
     *
     * @param  array<string, mixed>  $input  title, description, agent_notes
     */
    public function handle(Project $project, Author&Model $author, array $input): Issue
    {
        $validated = $this->validate($input, [
            'title' => ['required', 'string', 'max:255'],
            'description' => $this->markdownRules(),
            'agent_notes' => $this->markdownRules(),
        ]);

        return DB::transaction(function () use ($project, $author, $validated): Issue {
            // Issues are never deleted, so under this lock the highest number is the last one given out.
            $project = Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();

            $issue = new Issue($validated);
            $issue->account_id = $project->account_id;
            $issue->number = (int) $project->issues()->max('number') + 1;
            $issue->project()->associate($project);
            $issue->status()->associate($project->account->statuses()->where('kind', StatusKind::Backlog)->sole());
            $issue->author()->associate($author);
            $issue->save();

            if ($author instanceof Integration && $author->isBuilder()) {
                $this->setLabels->handle($issue, $project->account->labels()->where('name', Label::FOUND)->pluck('public_id')->all());
            }

            return $issue->refresh();
        });
    }
}
