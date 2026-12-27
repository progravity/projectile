<?php

namespace App\Actions\Integrations;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Integration;

class SetIntegrationRole
{
    use ValidatesInput;
    use ValidatesIntegrations;

    /**
     * Choose what an integration may change, from its next tool call on.
     *
     * @param  array<string, mixed>  $input  role
     */
    public function handle(Integration $integration, array $input): Integration
    {
        $integration->update($this->validate($input, ['role' => $this->roleRules()]));

        return $integration;
    }
}
