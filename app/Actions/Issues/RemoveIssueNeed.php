<?php

namespace App\Actions\Issues;

use App\Models\Change;
use App\Models\Issue;

class RemoveIssueNeed
{
    public function handle(Issue $issue, string $identifier): Issue
    {
        $needed = $issue->needs()->identifiedBy(trim($identifier))->first();

        if ($needed !== null) {
            $issue->needs()->detach($needed);
            Change::record($issue, __('removed the need for :issue', ['issue' => $needed->identifier()]));
        }

        return $issue->unsetRelation('needs');
    }
}
