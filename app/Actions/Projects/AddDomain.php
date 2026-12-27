<?php

namespace App\Actions\Projects;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Domain;
use App\Models\Project;
use Illuminate\Validation\Rule;

class AddDomain
{
    use ValidatesInput;

    /**
     * @param  array<string, mixed>  $input  name
     */
    public function handle(Project $project, array $input): Domain
    {
        $validated = $this->validate($input, [
            'name' => ['required', 'string', 'max:50', Rule::unique(Domain::class)->where('project_id', $project->id)],
        ]);

        $domain = $project->domains()->make($validated);
        $domain->account_id = $project->account_id;
        $domain->save();

        return $domain;
    }
}
