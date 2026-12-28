<?php

use App\Actions\Epics\AddMilestone;
use App\Actions\Epics\LeaveIssueOut;
use App\Actions\Epics\SetIssueMilestone;
use App\Actions\Issues\ChangeIssueStatus;
use App\Actions\Runs\RecordRunOutcome;
use App\Actions\Runs\StartRunEntry;
use App\Enums\EpicStatus;
use App\Enums\RunOutcome;
use App\Enums\StatusKind;
use App\Mcp\Tools\GetProjectTool;
use App\Models\Epic;
use App\Models\Integration;
use App\Models\Project;
use App\Models\Run;

/**
 * Mark an issue of a project, by its number.
 */
function markIssue(Epic $epic, int $number, StatusKind $status): void
{
    app(ChangeIssueStatus::class)->handle($epic->project->issues()->where('number', $number)->sole(), $status);
}

/**
 * An epic with an issue in review whose checks passed, two that are Done, one
 * in progress, one canceled, two to come, and a Done one left out of the run.
 */
function mixedEpic(): Epic
{
    $project = Project::factory()->create(['prefix' => 'CB']);
    $epic = Epic::factory()->for($project)->withIssues(8)->create(['name' => 'Booking', 'status' => EpicStatus::InProgress]);
    $entry = app(StartRunEntry::class)->handle(Run::factory()->for($epic)->create(), 'CB-1');
    app(RecordRunOutcome::class)->handle($entry, RunOutcome::NeedsReview, ['checks_passed' => true, 'question' => 'Which color?']);
    markIssue($epic, 2, StatusKind::Done);
    markIssue($epic, 3, StatusKind::Done);
    markIssue($epic, 4, StatusKind::InProgress);
    markIssue($epic, 5, StatusKind::Canceled);
    markIssue($epic, 8, StatusKind::Done);
    app(LeaveIssueOut::class)->handle($epic, 'CB-8', ['reason' => 'Later']);

    return $epic;
}

it('counts only Done issues as finished, and no canceled one in the total', function () {
    $progress = mixedEpic()->fresh()->progress();

    expect($progress)->finished->toBe(2)->total->toBe(6)->left()->toBe(4)->isComplete()->toBeFalse();
});

it('is complete when only canceled issues are not Done, and not when there is nothing to count', function (int $canceled, bool $isComplete) {
    $epic = Epic::factory()->withIssues(2)->create();
    markIssue($epic, 1, $canceled > 1 ? StatusKind::Canceled : StatusKind::Done);
    markIssue($epic, 2, StatusKind::Canceled);

    expect($epic->fresh()->progress()->isComplete())->toBe($isComplete);
})->with(['one canceled' => [1, true], 'all canceled' => [2, false]]);

it('still lets an issue in review whose checks passed meet the needs of another', function () {
    $epic = mixedEpic();

    expect($epic->project->issues()->where('number', 1)->sole())->isFinished()->toBeTrue()->isDone()->toBeFalse();
});

it('is the same on every page and in the tools', function () {
    $epic = mixedEpic();
    $milestone = app(AddMilestone::class)->handle($epic, ['name' => 'All of it']);
    $epic->runOrder()->with('issue.project')->get()
        ->each(fn ($row) => app(SetIssueMilestone::class)->handle($epic, $row->issue->identifier(), $milestone->public_id));
    $this->actingAs($epic->account->owner);

    $this->get(route('projects.show', 'CB'))->assertSee(['Booking is in progress, with 2 of 6 issues finished.', '2 of 6 finished']);
    $this->get(route('projects.epics', 'CB'))->assertSee('2 of 6 finished');
    $this->get(route('epics.show', $epic))->assertSeeInOrder(['2 of 6', 'finished', '4 to go', 'All of it', '2 of 6 finished']);

    $tool = readTool(Integration::factory()->for($epic->account)->create(), GetProjectTool::class, ['project' => 'CB']);
    expect($tool['epics'][0]['progress'])->toBe('2 of 6');
});

it('says there is nothing to count yet', function () {
    $epic = Epic::factory()->create(['name' => 'Booking', 'status' => EpicStatus::InProgress]);
    $this->actingAs($epic->account->owner);

    $this->get(route('projects.show', $epic->project->prefix))->assertSee(['Booking is in progress.', 'No issues yet'])->assertDontSee('0 of 0');
    $this->get(route('projects.epics', $epic->project->prefix))->assertSee('No issues yet')->assertDontSee('0 of 0');
});
