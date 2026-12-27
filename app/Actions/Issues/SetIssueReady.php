<?php

namespace App\Actions\Issues;

use App\Models\Issue;

class SetIssueReady
{
    /**
     * Mark whether an issue is ready for Claude Code.
     */
    public function handle(Issue $issue, bool $ready): Issue
    {
        $issue->update(['is_ready' => $ready]);

        return $issue;
    }
}
