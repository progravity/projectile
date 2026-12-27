<?php

namespace App\Actions\Statuses;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Status;
use Illuminate\Validation\Rule;

class RenameStatus
{
    use ValidatesInput;

    /**
     * @param  array<string, mixed>  $input  name
     */
    public function handle(Status $status, array $input): Status
    {
        $status->update($this->validate($input, [
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique(Status::class)->where('account_id', $status->account_id)->ignore($status),
            ],
        ]));

        return $status;
    }
}
