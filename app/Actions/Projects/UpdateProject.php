<?php

namespace App\Actions\Projects;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateProject
{
    use ValidatesInput;
    use ValidatesProjects;

    /**
     * Change the given fields. The prefix is fixed once the project has issues,
     * because their identifiers are built from it.
     *
     * @param  array<string, mixed>  $input  any of name, prefix, description
     */
    public function handle(Project $project, array $input): Project
    {
        $validated = $this->validate($input, [
            'name' => ['sometimes', 'required', ...$this->nameRules()],
            'prefix' => ['sometimes', 'required', ...$this->prefixRules($project->account_id, $project)],
            'description' => ['sometimes', ...$this->markdownRules()],
        ], $this->projectMessages());

        return DB::transaction(function () use ($project, $validated): Project {
            // The lock CreateIssue takes, so an issue cannot arrive between the check and the save.
            Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();

            $project->fill($validated);

            if ($project->isDirty('prefix') && $project->issues()->exists()) {
                $project->discardChanges();

                throw ValidationException::withMessages([
                    'prefix' => __('The prefix cannot change once the project has issues.'),
                ]);
            }

            $project->save();

            return $project;
        });
    }
}
