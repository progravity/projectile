<?php

use App\Actions\Issues\SetIssueReady;
use App\Mcp\Tools\UpdateIssueTool;
use App\Models\Integration;
use App\Models\Issue;
use Illuminate\Validation\ValidationException;

/**
 * An issue in an account that asks for two headings.
 */
function issueDescribed(?string $description): Issue
{
    $issue = Issue::factory()->create(['description' => $description]);
    $issue->account->forceFill(['issue_headings' => ['Context', 'Done when']])->save();

    return $issue;
}

it('refuses to mark an issue ready without a required heading, and names it', function (?string $description, string $missing) {
    $issue = issueDescribed($description);

    expect(fn () => app(SetIssueReady::class)->handle($issue, true))
        ->toThrow(ValidationException::class, "{$issue->identifier()} cannot be marked ready. Its description is missing the {$missing}.")
        ->and($issue->fresh()->is_ready)->toBeFalse();
})->with([
    'no description' => [null, 'headings “Context”, “Done when”'],
    'one missing' => ["## Context\n\nWhy", 'heading “Done when”'],
    'only as text' => ["## Context\n\nDone when", 'heading “Done when”'],
    'only in a code block' => ["## Context\n\n```\n## Done when\n```", 'heading “Done when”'],
    'only as part of another' => ["## Context\n\n## Done when it rains", 'heading “Done when”'],
]);

it('accepts the required headings however they are written', function (string $description) {
    $issue = issueDescribed($description);

    app(SetIssueReady::class)->handle($issue, true);

    expect($issue->fresh()->is_ready)->toBeTrue();
})->with([
    'any order, with others' => "## Done when\n\n## More\n\n## Context",
    'any level and case' => "# CONTEXT\n\n### done when",
    'a colon, or emphasis' => "## Context:\n\n## **Done when**",
    'underlined' => "Context\n=======\n\nDone when\n---------",
]);

it('leaves a ready issue ready, and can always mark one not ready', function () {
    $issue = issueDescribed(null);
    $issue->update(['is_ready' => true]);

    app(SetIssueReady::class)->handle($issue, true);
    expect($issue->fresh()->is_ready)->toBeTrue();

    app(SetIssueReady::class)->handle($issue, false);
    expect($issue->fresh()->is_ready)->toBeFalse();
});

it('says what is missing through the tool', function () {
    $issue = issueDescribed('## Context');

    callTool(Integration::factory()->for($issue->account)->create(), UpdateIssueTool::class, ['issue' => $issue->identifier(), 'ready' => true])
        ->assertHasErrors(['missing the heading “Done when”']);
});
