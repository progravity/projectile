<?php

use App\Actions\Epics\LeaveIssueOut;
use App\Actions\Issues\AddIssueNeed;
use App\Actions\Issues\ChangeIssueStatus;
use App\Actions\Issues\SetIssueReady;
use App\Actions\Runs\EndRun;
use App\Actions\Runs\RecordRunOutcome;
use App\Actions\Runs\StartRunEntry;
use App\Enums\EpicHealth;
use App\Enums\RunOutcome;
use App\Enums\RunResult;
use App\Enums\StatusKind;
use App\Models\Epic;
use App\Models\EpicIssue;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Run;

/**
 * An epic whose run order holds CB-1, CB-2 and so on, all ready and in Todo.
 */
function epicWith(int $issues): Epic
{
    return Epic::factory()->for(Project::factory()->create(['prefix' => 'CB']))->withIssues($issues)->create();
}

function issueNumber(Epic $epic, int $number): Issue
{
    return $epic->project->issues()->where('number', $number)->sole();
}

/**
 * The waiting rows' issue numbers, each with those it waits on.
 *
 * @return array<int, array<int, int>>
 */
function waiting(Epic $epic): array
{
    return $epic->fresh()->standing()->filter(fn (EpicIssue $row) => $row->isWaiting())
        ->mapWithKeys(fn (EpicIssue $row) => [$row->issue->number => $row->unfinishedNeeds()->pluck('number')->all()])->all();
}

it('has the first ready issue in Todo next, by position', function () {
    $epic = epicWith(4);
    app(ChangeIssueStatus::class)->handle(issueNumber($epic, 1), StatusKind::Backlog);
    app(SetIssueReady::class)->handle(issueNumber($epic, 2), false);

    expect($epic->nextIssue()?->number)->toBe(3);
});

it('has no issue next that is left out, or when nothing can start', function () {
    $epic = epicWith(1);
    app(LeaveIssueOut::class)->handle($epic, 'CB-1', ['reason' => 'Later']);

    expect($epic->nextIssue())->toBeNull();
});

it('passes over a waiting row, which says what it waits on', function () {
    $epic = epicWith(4);
    app(ChangeIssueStatus::class)->handle(issueNumber($epic, 1), StatusKind::InProgress);
    app(AddIssueNeed::class)->handle(issueNumber($epic, 3), 'CB-1');
    app(AddIssueNeed::class)->handle(issueNumber($epic, 3), 'CB-2');
    app(ChangeIssueStatus::class)->handle(issueNumber($epic, 2), StatusKind::Done);

    expect(waiting($epic))->toBe([3 => [1]])
        ->and($epic->fresh()->nextIssue()?->number)->toBe(4);

    app(ChangeIssueStatus::class)->handle(issueNumber($epic, 1), StatusKind::Done);

    expect(waiting($epic))->toBe([])
        ->and($epic->fresh()->nextIssue()?->number)->toBe(3);
});

it('waits on a need outside the run order too', function () {
    $epic = epicWith(1);
    Issue::factory()->for($epic->project)->create();
    app(AddIssueNeed::class)->handle(issueNumber($epic, 1), 'CB-2');

    expect(waiting($epic))->toBe([1 => [2]])->and($epic->nextIssue())->toBeNull();
});

it('does not call a finished or canceled row waiting', function (StatusKind $kind) {
    $epic = epicWith(2);
    app(AddIssueNeed::class)->handle(issueNumber($epic, 2), 'CB-1');
    app(ChangeIssueStatus::class)->handle(issueNumber($epic, 2), $kind);

    expect(waiting($epic))->toBe([]);
})->with([StatusKind::Done, StatusKind::Canceled]);

it('counts the finished issues in the run order', function () {
    $epic = epicWith(3);
    app(ChangeIssueStatus::class)->handle(issueNumber($epic, 1), StatusKind::Done);
    app(ChangeIssueStatus::class)->handle(issueNumber($epic, 2), StatusKind::Done);
    app(LeaveIssueOut::class)->handle($epic, 'CB-2', ['reason' => 'Later']);

    expect($epic->fresh()->finishedCount())->toBe(1);
});

it('has no health before its first run', function () {
    expect(epicWith(1)->health())->toBeNull();
});

it('takes its health from the outcomes and result of its run', function (array $outcomes, RunResult $result, EpicHealth $health) {
    $epic = epicWith(3);
    $run = Run::factory()->for($epic)->create();

    foreach ($outcomes as $index => $outcome) {
        $entry = app(StartRunEntry::class)->handle($run, 'CB-'.($index + 1));

        if ($outcome !== null) {
            app(RecordRunOutcome::class)->handle($entry, $outcome, ['question' => 'Which one?']);
        }
    }

    if ($result !== RunResult::Running) {
        app(EndRun::class)->handle($run, $result);
    }

    expect($epic->fresh()->health())->toBe($health);
})->with([
    'all closed' => [[RunOutcome::Closed, RunOutcome::Closed], RunResult::Finished, EpicHealth::OnTrack],
    'all closed by the time cap' => [[RunOutcome::Closed], RunResult::ReachedTimeCap, EpicHealth::OnTrack],
    'one needs review' => [[RunOutcome::Closed, RunOutcome::NeedsReview], RunResult::Finished, EpicHealth::AtRisk],
    'one set aside' => [[RunOutcome::SetAside, RunOutcome::Closed], RunResult::Finished, EpicHealth::AtRisk],
    'one stopped in a finished run' => [[RunOutcome::Stopped], RunResult::Finished, EpicHealth::AtRisk],
    'one never ended' => [[RunOutcome::Closed, null], RunResult::ReachedTimeCap, EpicHealth::AtRisk],
    'the run stopped' => [[RunOutcome::Closed], RunResult::Stopped, EpicHealth::OffTrack],
    'still going' => [[RunOutcome::Closed, null], RunResult::Running, EpicHealth::OnTrack],
    'still going with one set aside' => [[RunOutcome::SetAside, null], RunResult::Running, EpicHealth::AtRisk],
]);

it('is at risk when the run left a row waiting, until another run', function () {
    $epic = epicWith(3);
    app(AddIssueNeed::class)->handle(issueNumber($epic, 3), 'CB-2');
    $run = Run::factory()->for($epic)->create();
    $entry = app(StartRunEntry::class)->handle($run, 'CB-1');
    app(RecordRunOutcome::class)->handle($entry, RunOutcome::Closed);
    expect($epic->fresh()->health())->toBe(EpicHealth::OnTrack);

    app(EndRun::class)->handle($run, RunResult::Finished);
    app(ChangeIssueStatus::class)->handle(issueNumber($epic, 2), StatusKind::Done);
    expect($epic->fresh()->health())->toBe(EpicHealth::AtRisk);

    app(EndRun::class)->handle(Run::factory()->for($epic)->create(), RunResult::Finished);
    expect($epic->fresh()->health())->toBe(EpicHealth::OnTrack);
});
