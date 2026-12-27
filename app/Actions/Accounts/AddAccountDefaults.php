<?php

namespace App\Actions\Accounts;

use App\Enums\StatusKind;
use App\Models\Account;

class AddAccountDefaults
{
    /**
     * Label names, with the group each belongs to.
     */
    private const array LABELS = [
        'Found' => null,
        'Manual' => null,
        'Bug' => 'Type',
        'Feature' => 'Type',
        'Improvement' => 'Type',
        'Idea' => 'Type',
    ];

    /**
     * Give an account the statuses and labels it starts with. Any it already
     * has are left as they are.
     */
    public function handle(Account $account): void
    {
        foreach (StatusKind::cases() as $kind) {
            $account->statuses()->firstOrCreate(['kind' => $kind], ['name' => $kind->defaultName()]);
        }

        foreach (self::LABELS as $name => $group) {
            $account->labels()->firstOrCreate(['name' => $name], ['group' => $group]);
        }
    }
}
