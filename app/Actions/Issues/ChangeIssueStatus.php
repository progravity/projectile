<?php

namespace App\Actions\Issues;

use App\Enums\StatusKind;
use App\Models\Issue;

class ChangeIssueStatus
{
    public function handle(Issue $issue, StatusKind $kind): Issue
    {
        $issue->status()->associate($issue->account->statuses()->where('kind', $kind)->sole());
        $issue->save();

        return $issue;
    }
}
