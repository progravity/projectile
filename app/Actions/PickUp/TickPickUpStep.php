<?php

namespace App\Actions\PickUp;

use App\Models\Change;
use App\Models\PickUpStep;
use Illuminate\Support\Str;

class TickPickUpStep
{
    /**
     * Tick a step off, or make it one to do again. This leaves who wrote the
     * list, and when, as they are.
     */
    public function handle(PickUpStep $step, bool $done): PickUpStep
    {
        $step->update(['is_done' => $done]);

        if ($step->wasChanged('is_done')) {
            $words = ['step' => Str::limit(Str::squish($step->text), 80)];
            Change::record($step->project, $done ? __('ticked off “:step”', $words) : __('unticked “:step”', $words));
        }

        return $step;
    }
}
