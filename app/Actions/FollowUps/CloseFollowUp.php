<?php

namespace App\Actions\FollowUps;

use App\Models\FollowUp;
use Illuminate\Support\Facades\DB;

class CloseFollowUp
{
    use LocksFollowUps;

    /**
     * Close a follow-up as handled.
     */
    public function handle(FollowUp $followUp): FollowUp
    {
        return DB::transaction(function () use ($followUp): FollowUp {
            $followUp = $this->lockOpen($followUp);
            $followUp->closed_at = now();
            $followUp->save();

            return $followUp;
        });
    }
}
