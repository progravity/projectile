<?php

namespace App\Actions\Issues;

use App\Models\Issue;
use App\Support\Markdown;
use Illuminate\Validation\ValidationException;

class SetIssueReady
{
    /**
     * Mark whether an issue is ready for Claude Code. To become ready, its
     * description needs every heading the account asks for.
     */
    public function handle(Issue $issue, bool $ready): Issue
    {
        if ($ready && ! $issue->is_ready) {
            $missing = Markdown::missingHeadings($issue->description, $issue->account->issue_headings ?? []);

            if ($missing !== []) {
                throw ValidationException::withMessages(['ready' => trans_choice(
                    ':issue cannot be marked ready. Its description is missing the heading :headings.|:issue cannot be marked ready. Its description is missing the headings :headings.',
                    count($missing),
                    ['issue' => $issue->identifier(), 'headings' => implode(', ', array_map(fn (string $heading): string => "“{$heading}”", $missing))],
                )]);
            }
        }

        $issue->update(['is_ready' => $ready]);

        return $issue;
    }
}
