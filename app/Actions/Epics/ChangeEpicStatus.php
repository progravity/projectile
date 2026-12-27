<?php

namespace App\Actions\Epics;

use App\Enums\EpicStatus;
use App\Models\Epic;

class ChangeEpicStatus
{
    public function handle(Epic $epic, EpicStatus $status): Epic
    {
        $epic->status = $status;
        $epic->save();

        return $epic;
    }
}
