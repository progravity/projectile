<?php

namespace App\Livewire\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * The signed-in user, for a page behind the auth middleware. A request
 * without one (a session that ended between page load and a Livewire
 * update) is a 403 rather than a null to trip over.
 */
trait RequiresSignedInUser
{
    protected function user(): User
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}
