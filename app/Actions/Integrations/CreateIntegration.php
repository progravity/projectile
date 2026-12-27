<?php

namespace App\Actions\Integrations;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Account;
use App\Models\Integration;
use Illuminate\Validation\Rule;

class CreateIntegration
{
    use ValidatesInput;

    /**
     * Add an integration to the account, switched on.
     *
     * @param  array<string, mixed>  $input  name
     */
    public function handle(Account $account, array $input): Integration
    {
        $integration = $account->integrations()->make($this->validate($input, [
            'name' => ['required', 'string', 'max:50', Rule::unique(Integration::class)->where('account_id', $account->id)],
        ]));
        $integration->is_active = true;
        $integration->save();

        return $integration;
    }
}
