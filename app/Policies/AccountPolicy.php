<?php

namespace App\Policies;

use App\Models\Account;
use App\Models\User;
use JamesGifford\Auth\SystemRole;

class AccountPolicy
{
    /**
     * Change projects, issues, comments and documents: every member but a viewer.
     */
    public function contribute(User $user, Account $account): bool
    {
        $role = $user->roleIn($account);

        return $role !== null && $role->key !== SystemRole::VIEWER;
    }

    /**
     * Change the account's settings: the owner and administrators.
     */
    public function manage(User $user, Account $account): bool
    {
        return $user->isAdminOf($account);
    }
}
