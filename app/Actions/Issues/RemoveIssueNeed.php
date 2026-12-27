<?php

namespace App\Actions\Issues;

use App\Models\Issue;

class RemoveIssueNeed
{
    public function handle(Issue $issue, string $identifier): Issue
    {
        $issue->needs()->detach($issue->project->issues()->identifiedBy($identifier)->pluck('id'));

        return $issue->unsetRelation('needs');
    }
}
