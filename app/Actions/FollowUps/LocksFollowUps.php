<?php

namespace App\Actions\FollowUps;

use App\Models\FollowUp;
use Illuminate\Validation\ValidationException;

trait LocksFollowUps
{
    /**
     * Lock a follow-up to close it, which happens once. Call this in a
     * transaction.
     */
    protected function lockOpen(FollowUp $followUp): FollowUp
    {
        $locked = FollowUp::query()->whereKey($followUp->id)->lockForUpdate()->sole();

        if (! $locked->isOpen()) {
            throw ValidationException::withMessages(['follow_up' => __('That follow-up is already closed.')]);
        }

        return $locked;
    }
}
