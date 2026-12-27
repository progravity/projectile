<?php

namespace App\Actions\Labels;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Account;
use App\Models\Change;
use App\Models\Label;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CreateLabel
{
    use ValidatesInput;

    /**
     * Add a label to the account. A group is only a name shared by its labels,
     * so one written in a different case joins the group that already exists.
     *
     * @param  array<string, mixed>  $input  name, group
     */
    public function handle(Account $account, array $input): Label
    {
        $validated = $this->validate($input, [
            'name' => ['required', 'string', 'max:50', Rule::unique(Label::class)->where('account_id', $account->id)],
            'group' => ['nullable', 'string', 'max:50'],
        ]);

        if (isset($validated['group'])) {
            $validated['group'] = $account->labels()->whereNotNull('group')->pluck('group')
                ->first(fn (string $group): bool => Str::lower($group) === Str::lower($validated['group']), $validated['group']);
        }

        $label = $account->labels()->create($validated);
        Change::record($account, __('added the label “:label”', ['label' => $label->name]));

        return $label;
    }
}
