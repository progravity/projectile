<?php

namespace App\Actions\Integrations;

use App\Enums\IntegrationRole;
use Illuminate\Validation\Rule;

/**
 * Used with ValidatesInput.
 */
trait ValidatesIntegrations
{
    /**
     * @return array<int, mixed>
     */
    protected function roleRules(): array
    {
        return ['required', Rule::enum(IntegrationRole::class)];
    }

    /**
     * @return array<int, string>
     */
    protected function fixedModelRules(): array
    {
        return ['nullable', 'string', 'max:100'];
    }
}
