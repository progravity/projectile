<?php

use App\Enums\EpicStatus;
use App\Enums\StatusKind;
use App\Models\Epic;
use App\Models\Issue;
use App\Models\Project;

/**
 * @return list<int>
 */
function nextUpNumbers(Project $project): array
{
    return $project->nextUp()->pluck('issue.number')->all();
}

it('has the next five issues from the run orders of epics in progress', function () {
    $project = Project::factory()->create();
    Epic::factory()->for($project)->withIssues(1)->create(['status' => EpicStatus::Planned]);
    Epic::factory()->for($project)->withIssues(4)->create(['status' => EpicStatus::InProgress]);
    Epic::factory()->for($project)->withIssues(3)->create(['status' => EpicStatus::InProgress]);
    Epic::factory()->for($project)->withIssues(1)->create(['status' => EpicStatus::Completed]);
    Issue::factory()->for($project)->ready()->status(StatusKind::Todo)->create();

    expect(nextUpNumbers($project))->toBe([2, 3, 4, 5, 6]);
});

it('leaves out an issue that has been started, is over or is left out of the run', function (StatusKind $status, bool $next) {
    $project = Project::factory()->create();
    $epic = Epic::factory()->for($project)->withIssues(3)->create(['status' => EpicStatus::InProgress]);
    $epic->epicIssues()->where('position', 3)->update(['position' => null]);
    $project->issues()->where('number', 1)->sole()->status()->associate($project->account->statuses()->where('kind', $status)->sole())->save();

    expect(nextUpNumbers($project))->toBe($next ? [1, 2] : [2]);
})->with([
    [StatusKind::Backlog, true], [StatusKind::Todo, true], [StatusKind::InProgress, false],
    [StatusKind::InReview, false], [StatusKind::Done, false], [StatusKind::Canceled, false],
]);
