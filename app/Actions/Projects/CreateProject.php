<?php

namespace App\Actions\Projects;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Account;
use App\Models\Project;

class CreateProject
{
    use ValidatesInput;
    use ValidatesProjects;

    /**
     * @param  array<string, mixed>  $input  name, prefix, description
     */
    public function handle(Account $account, array $input): Project
    {
        $validated = $this->validate($input, [
            'name' => ['required', ...$this->nameRules()],
            'prefix' => ['required', ...$this->prefixRules($account->id)],
            'description' => $this->markdownRules(),
        ], $this->projectMessages());

        return $account->projects()->create($validated);
    }
}
