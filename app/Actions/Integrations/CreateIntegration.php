<?php

namespace App\Actions\Integrations;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Account;
use App\Models\Integration;
use Illuminate\Validation\Rule;

class CreateIntegration
{
    use ValidatesInput;
    use ValidatesIntegrations;

    /**
     * Add an integration to the account, switched on. It is a Builder unless
     * it is given another role.
     *
     * @param  array<string, mixed>  $input  name, and any of role, model
     */
    public function handle(Account $account, array $input): Integration
    {
        $integration = $account->integrations()->make($this->validate($input, [
            'name' => ['required', 'string', 'max:50', Rule::unique(Integration::class)->where('account_id', $account->id)],
            'role' => ['sometimes', ...$this->roleRules()],
            'model' => $this->fixedModelRules(),
        ]));
        $integration->is_active = true;
        $integration->save();

        return $integration;
    }
}
