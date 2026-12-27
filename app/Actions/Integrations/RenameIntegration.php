<?php

namespace App\Actions\Integrations;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Integration;
use Illuminate\Validation\Rule;

class RenameIntegration
{
    use ValidatesInput;

    /**
     * Rename an integration, along with everything it has written.
     *
     * @param  array<string, mixed>  $input  name
     */
    public function handle(Integration $integration, array $input): Integration
    {
        $integration->update($this->validate($input, [
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique(Integration::class)->where('account_id', $integration->account_id)->ignore($integration),
            ],
        ]));

        return $integration;
    }
}
