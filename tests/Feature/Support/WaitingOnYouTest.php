<?php

use App\Actions\Runs\RecordRunOutcome;
use App\Actions\Runs\StartRunEntry;
use App\Enums\RunOutcome;
use App\Enums\StatusKind;
use App\Models\Epic;
use App\Models\FollowUp;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Run;
use App\Support\WaitingOnYou;

/**
 * An issue with a label, in a status.
 */
function labeledIssue(Project $project, string $label, StatusKind $status): Issue
{
    $issue = Issue::factory()->for($project)->status($status)->create();
    $issue->labels()->attach($project->account->labels()->where('name', $label)->sole());

    return $issue;
}

it('has Manual issues that are not over', function (StatusKind $status, bool $waits) {
    $project = Project::factory()->create();
    $issue = labeledIssue($project, 'Manual', $status);

    expect(WaitingOnYou::in($project)->manual->contains($issue))->toBe($waits)
        ->and(WaitingOnYou::counts($project->account))->toBe($waits ? [$project->id => 1] : []);
})->with([
    [StatusKind::Backlog, true], [StatusKind::Todo, true], [StatusKind::InProgress, true],
    [StatusKind::Done, false], [StatusKind::Canceled, false],
]);

it('has Found issues still in the backlog', function (StatusKind $status, bool $waits) {
    $project = Project::factory()->create();
    $issue = labeledIssue($project, 'Found', $status);

    expect(WaitingOnYou::in($project)->found->contains($issue))->toBe($waits);
})->with([[StatusKind::Backlog, true], [StatusKind::Todo, false], [StatusKind::Done, false]]);

it('has issues in review with the question from their latest entry', function () {
    $epic = Epic::factory()->for(Project::factory()->create(['prefix' => 'CB']))->withIssues(1)->create();
    foreach (['First?', 'Second?'] as $question) {
        $epic->project->issues()->sole()->status()->associate($epic->account->statuses()->where('kind', StatusKind::Todo)->sole())->save();
        $entry = app(StartRunEntry::class)->handle(Run::factory()->for($epic)->create(), 'CB-1');
        app(RecordRunOutcome::class)->handle($entry, RunOutcome::NeedsReview, ['question' => $question]);
    }

    expect(WaitingOnYou::in($epic->project)->inReview->sole()->latestRunEntry->question)->toBe('Second?');
});

it('counts an issue once, and only what waits in each project', function () {
    $project = Project::factory()->create();
    $second = Project::factory()->for($project->account)->create();
    labeledIssue($project, 'Manual', StatusKind::InReview);
    labeledIssue($project, 'Found', StatusKind::Backlog)->labels()->attach($project->account->labels()->where('name', 'Manual')->sole());
    Issue::factory()->for($project)->create();
    FollowUp::factory()->for($project)->create();
    FollowUp::factory()->for($project)->closed()->create();
    FollowUp::factory()->for($second)->create();
    FollowUp::factory()->create();

    expect(WaitingOnYou::counts($project->account))->toBe([$project->id => 3, $second->id => 1])
        ->and(WaitingOnYou::in($project)->count())->toBe(3);
});
