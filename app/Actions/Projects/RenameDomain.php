<?php

namespace App\Actions\Projects;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Domain;
use Illuminate\Validation\Rule;

class RenameDomain
{
    use ValidatesInput;

    /**
     * @param  array<string, mixed>  $input  name
     */
    public function handle(Domain $domain, array $input): Domain
    {
        $domain->update($this->validate($input, [
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique(Domain::class)->where('project_id', $domain->project_id)->ignore($domain),
            ],
        ]));

        return $domain;
    }
}
