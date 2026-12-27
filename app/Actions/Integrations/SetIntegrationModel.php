<?php

namespace App\Actions\Integrations;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Integration;

class SetIntegrationModel
{
    use ValidatesInput;
    use ValidatesIntegrations;

    /**
     * Fix the model an integration is, or let it say so at the start of each
     * run. What it has already written keeps the model it was written with.
     *
     * @param  array<string, mixed>  $input  model
     */
    public function handle(Integration $integration, array $input): Integration
    {
        $integration->update($this->validate($input, ['model' => ['present', ...$this->fixedModelRules()]]));

        return $integration;
    }
}
