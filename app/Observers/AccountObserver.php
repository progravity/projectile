<?php

namespace App\Observers;

use App\Actions\Accounts\AddAccountDefaults;
use App\Models\Account;

class AccountObserver
{
    public function __construct(private AddAccountDefaults $addAccountDefaults) {}

    /**
     * Give a new account its statuses, labels and issue template, in the same transaction.
     */
    public function created(Account $account): void
    {
        $this->addAccountDefaults->handle($account);
    }
}
