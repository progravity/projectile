<?php

use App\Actions\Epics\LeaveIssueOut;
use App\Actions\Issues\AddIssueNeed;
use App\Actions\Issues\ChangeIssueStatus;
use App\Actions\Runs\RecordRunOutcome;
use App\Actions\Runs\StartRunEntry;
use App\Enums\EpicStatus;
use App\Enums\RunOutcome;
use App\Enums\StatusKind;
use App\Mcp\Tools\ArrangeEpicTool;
use App\Mcp\Tools\CreateEpicTool;
use App\Mcp\Tools\GetEpicTool;
use App\Mcp\Tools\GetNextIssueTool;
use App\Mcp\Tools\UpdateEpicTool;
use App\Models\Epic;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Run;

beforeEach(function () {
    $this->integration = Integration::factory()->create();
    $this->project = Project::factory()->for($this->integration->account)->create(['prefix' => 'CB']);
});

/**
 * CB/booking, whose run order holds CB-1, CB-2 and so on.
 */
function booking(Project $project, int $issues): Epic
{
    return Epic::factory()->for($project)->withIssues($issues)->create(['name' => 'Booking', 'summary' => 'Book a time']);
}

/**
 * @return list<int>
 */
function runOrderOf(Epic $epic): array
{
    return $epic->runOrder()->with('issue')->get()->pluck('issue.number')->all();
}

it('gets an epic with its run order and the issues left out', function () {
    $epic = booking($this->project, 4);
    $epic->update(['outcome' => 'It works', 'branch' => 'epic/booking', 'time_cap_hours' => 3]);
    $issue = fn (int $number) => $this->project->issues()->where('number', $number)->sole();
    app(AddIssueNeed::class)->handle($issue(3), 'CB-1');
    app(ChangeIssueStatus::class)->handle($issue(2), StatusKind::Done);
    app(LeaveIssueOut::class)->handle($epic, 'CB-4', ['reason' => 'Later']);

    $reply = readTool($this->integration, GetEpicTool::class, ['epic' => 'CB/booking']);

    expect($reply)->toMatchArray([
        'epic' => 'CB/booking', 'summary' => 'Book a time', 'status' => 'planned', 'outcome' => 'It works',
        'branch' => 'epic/booking', 'time_cap_hours' => 3, 'next' => 'CB-1',
    ])->not->toHaveKey('health')
        ->and(array_column($reply['run_order'], 'status', 'issue'))->toBe(['CB-1' => 'todo', 'CB-2' => 'done', 'CB-3' => 'todo'])
        ->and($reply['run_order'][2])->toMatchArray(['position' => 3, 'needs' => ['CB-1'], 'waits_on' => ['CB-1']])
        ->and($reply['left_out'][0])->toMatchArray(['issue' => 'CB-4', 'reason' => 'Later']);
});

it('hands out the next issue, or says why there is none', function () {
    $epic = booking($this->project, 1);
    $next = fn () => callTool($this->integration, GetNextIssueTool::class, ['epic' => 'CB/booking'])->assertOk();

    expect(readTool($this->integration, GetNextIssueTool::class, ['epic' => 'CB/booking']))->toMatchArray(['issue' => 'CB-1', 'position' => 1]);

    $issue = $epic->project->issues()->sole();
    $issue->update(['is_ready' => false]);
    $next()->assertSee('None. Nothing is left to run. Not ready: CB-1.');

    app(ChangeIssueStatus::class)->handle($issue, StatusKind::Done);
    $next()->assertSee('None. Every issue in the run order is finished.');

    app(LeaveIssueOut::class)->handle($epic, 'CB-1', ['reason' => 'Later']);
    $next()->assertSee('None. The run order is empty.');
});

it('says what is left when there is no next issue', function (array $statuses, string $message) {
    booking($this->project, count($statuses));
    foreach ($statuses as $index => $status) {
        app(ChangeIssueStatus::class)->handle($this->project->issues()->where('number', $index + 1)->sole(), $status);
    }

    callTool($this->integration, GetNextIssueTool::class, ['epic' => 'CB/booking'])->assertOk()->assertSee("None. {$message}");
})->with([
    'all finished or canceled' => [[StatusKind::Done, StatusKind::Canceled], 'Every issue in the run order is finished.'],
    'only In Review left' => [[StatusKind::InReview, StatusKind::Done, StatusKind::InReview], 'Nothing is left to run. Waiting for review: CB-1, CB-3.'],
]);

it('does not call an issue In Review finished when its checks passed', function () {
    $run = Run::factory()->for(booking($this->project, 1))->create();
    app(RecordRunOutcome::class)->handle(app(StartRunEntry::class)->handle($run, 'CB-1'), RunOutcome::NeedsReview, ['question' => 'Which color?', 'checks_passed' => true]);

    callTool($this->integration, GetNextIssueTool::class, ['epic' => 'CB/booking'])
        ->assertSee('None. Nothing is left to run. Waiting for review: CB-1.');
});

it('groups what is left by why, in the tool and on the epic page', function () {
    $epic = booking($this->project, 7);
    $issue = fn (int $number) => $this->project->issues()->where('number', $number)->sole();
    $statuses = [1 => StatusKind::InProgress, 2 => StatusKind::Done, 3 => StatusKind::InReview, 4 => StatusKind::Backlog, 7 => StatusKind::Canceled];
    foreach ($statuses as $number => $status) {
        app(ChangeIssueStatus::class)->handle($issue($number), $status);
    }
    $issue(5)->update(['is_ready' => false]);
    app(AddIssueNeed::class)->handle($issue(6), 'CB-1');
    $message = 'Nothing is left to run. Waiting for review: CB-3. In progress: CB-1. Not ready: CB-4, CB-5. Waiting on another issue: CB-6.';

    callTool($this->integration, GetNextIssueTool::class, ['epic' => 'CB/booking'])->assertSee("None. {$message}");
    $this->actingAs($this->project->account->owner)->get(route('epics.show', $epic))->assertOk()->assertSee($message);
});

it('creates an epic as the integration, with milestones', function () {
    callTool($this->integration, CreateEpicTool::class, [
        'project' => 'CB', 'name' => 'Online booking', 'summary' => 'Book a time', 'outcome' => 'It works', 'milestones' => ['First', 'Second'],
    ])->assertOk()->assertSee('Created the epic CB/online-booking.');

    expect($this->project->epics()->sole())
        ->outcome->toBe('It works')->status->toBe(EpicStatus::Planned)
        ->milestones->pluck('name')->all()->toBe(['First', 'Second'])
        ->author->is($this->integration)->toBeTrue();
});

it('refuses an epic with a name the project already has', function () {
    booking($this->project, 0);

    callTool($this->integration, CreateEpicTool::class, ['project' => 'CB', 'name' => 'Booking!', 'summary' => 'Again'])
        ->assertHasErrors(['Another epic in this project already has the slug booking.']);
});

it('changes an epic, its status and its milestones', function () {
    $epic = booking($this->project, 0);
    callTool($this->integration, UpdateEpicTool::class, ['epic' => 'CB/booking', 'add_milestones' => ['First', 'Second']])->assertOk();
    [$first, $second] = $epic->milestones()->get();

    callTool($this->integration, UpdateEpicTool::class, [
        'epic' => 'CB/booking', 'name' => 'Bookings', 'status' => 'in_progress', 'done_means' => 'All of it', 'time_cap_hours' => 4,
        'rename_milestones' => [['id' => $first->public_id, 'name' => 'One']], 'describe_milestones' => [['id' => $first->public_id, 'description' => 'The start']],
        'remove_milestones' => [$second->public_id],
    ])->assertOk()->assertSee(['CB/booking, now CB/bookings: ', 'changed the status from “Planned” to “In Progress”', 'renamed the milestone “First” to “One”']);

    expect($epic->fresh())->slug->toBe('bookings')->status->toBe(EpicStatus::InProgress)->done_means->toBe('All of it')
        ->summary->toBe('Book a time')->milestones->pluck('name')->all()->toBe(['One'])
        ->and(readTool($this->integration, GetEpicTool::class, ['epic' => 'CB/bookings'])['milestones'])
        ->toBe([['id' => $first->public_id, 'name' => 'One', 'description' => 'The start']]);
});

it('refuses what an epic cannot take', function (array $arguments, string $message) {
    booking($this->project, 0);

    callTool($this->integration, UpdateEpicTool::class, ['epic' => 'CB/booking', ...$arguments])->assertHasErrors([$message]);
})->with([
    'an epic there is not' => [['epic' => 'CB/none'], 'There is no epic CB/none. Name an epic like CB/online-booking.'],
    'a milestone it does not have' => [['remove_milestones' => ['mile_x']], 'CB/booking has no milestone mile_x. get_epic lists its milestones.'],
    'a status there is not' => [['status' => 'done'], 'status must be one of: planned, in_progress, completed, canceled.'],
    'too long a time cap' => [['time_cap_hours' => 500], 'must be between 1 and 168'],
]);

it('arranges an epic', function () {
    $epic = booking($this->project, 2);
    Issue::factory()->for($this->project)->create();
    $arrange = fn (array $arguments) => callTool($this->integration, ArrangeEpicTool::class, ['epic' => 'CB/booking', ...$arguments])->assertOk();

    $arrange(['issue' => 'CB-3', 'action' => 'add', 'position' => 1, 'delivers' => 'A page'])
        ->assertSee('CB/booking: added CB-3 to the run order; moved CB-3 from place 3 to 1.');
    expect(runOrderOf($epic))->toBe([3, 1, 2])
        ->and($epic->runOrder()->first()->delivers)->toBe('A page');

    $arrange(['issue' => 'CB-3', 'action' => 'move', 'position' => 2]);
    expect(runOrderOf($epic))->toBe([1, 3, 2]);

    $arrange(['issue' => 'CB-1', 'action' => 'leave_out', 'reason' => 'Later'])->assertSee('left CB-1 out of the run: Later');
    expect(runOrderOf($epic))->toBe([3, 2]);

    $arrange(['issue' => 'CB-1', 'action' => 'put_back']);
    expect(runOrderOf($epic))->toBe([3, 2, 1]);

    $arrange(['issue' => 'CB-3', 'action' => 'set_delivers', 'delivers' => null])->assertSee('changed what CB-3 delivers');
    expect($epic->runOrder()->first()->delivers)->toBeNull();
});

it('refuses an arrangement that does not fit', function (array $arguments, string $message) {
    $epic = booking($this->project, 2);
    app(AddIssueNeed::class)->handle($this->project->issues()->where('number', 2)->sole(), 'CB-1');

    callTool($this->integration, ArrangeEpicTool::class, ['epic' => 'CB/booking', ...$arguments])->assertHasErrors([$message]);

    expect(runOrderOf($epic))->toBe([1, 2]);
})->with([
    'ahead of what it needs' => [['issue' => 'CB-2', 'action' => 'move', 'position' => 1], 'CB-2 needs CB-1, so CB-1 must come first in the run order.'],
    'past the end' => [['issue' => 'CB-1', 'action' => 'move', 'position' => 5], 'Choose a position from 1 to 2. get_epic shows the run order.'],
    'left out without a reason' => [['issue' => 'CB-1', 'action' => 'leave_out'], 'leave_out needs reason.'],
    'a move without a position' => [['issue' => 'CB-1', 'action' => 'move'], 'move needs position.'],
    'more than one change' => [['issue' => 'CB-1', 'action' => 'move', 'position' => 1, 'delivers' => 'A page'], 'move does not take delivers.'],
    'already there' => [['issue' => 'CB-1', 'action' => 'add'], 'CB-1 is already in the epic Booking.'],
    'not in the epic' => [['issue' => 'CB-9', 'action' => 'put_back'], 'There is no such issue in this epic.'],
]);
