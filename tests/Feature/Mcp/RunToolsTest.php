<?php

use App\Enums\EpicStatus;
use App\Enums\RunResult;
use App\Enums\StatusKind;
use App\Mcp\Tools\EndEntryTool;
use App\Mcp\Tools\EndRunTool;
use App\Mcp\Tools\GetEpicTool;
use App\Mcp\Tools\GetNextIssueTool;
use App\Mcp\Tools\GetRunTool;
use App\Mcp\Tools\StartEntryTool;
use App\Mcp\Tools\StartRunTool;
use App\Mcp\Tools\UpdateRunTool;
use App\Mcp\Tools\WritePickUpHereTool;
use App\Models\Epic;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Run;

beforeEach(function () {
    $this->integration = Integration::factory()->create(['name' => 'My Claude']);
    $this->project = Project::factory()->for($this->integration->account)->create(['prefix' => 'CB']);
});

/**
 * Start a run through the tool, and find it.
 */
function startRunOn(Integration $integration, string $on): Run
{
    callTool($integration, StartRunTool::class, ['on' => $on, 'model' => 'Fable 5.2'])->assertOk();

    return Run::query()->latest('id')->firstOrFail();
}

/**
 * Write Pick up here for CB, without which a run cannot end.
 */
function writeNextStep(Integration $integration): void
{
    callTool($integration, WritePickUpHereTool::class, ['project' => 'CB', 'steps' => [['text' => 'Go on']]])->assertOk();
}

it('walks a whole epic run', function () {
    $epic = Epic::factory()->for($this->project)->withIssues(3)->create(['name' => 'Booking', 'time_cap_hours' => 3]);
    $status = fn (string $issue) => $this->project->issues()->identifiedBy($issue)->sole()->status->kind;
    $next = fn () => readTool($this->integration, GetNextIssueTool::class, ['epic' => 'CB/booking'])['issue'];
    $health = fn () => readTool($this->integration, GetEpicTool::class, ['epic' => 'CB/booking'])['health'] ?? null;

    expect($health())->toBeNull();

    callTool($this->integration, StartRunTool::class, ['on' => 'CB/booking', 'model' => 'Fable 5.2', 'effort' => 'high', 'starting_commit' => 'abc1234'])
        ->assertOk()->assertSee('Started the run run_');
    $run = readTool($this->integration, GetEpicTool::class, ['epic' => 'CB/booking'])['latest_run'];
    expect($epic->fresh()->status)->toBe(EpicStatus::InProgress);

    expect($next())->toBe('CB-1');
    callTool($this->integration, StartEntryTool::class, ['run' => $run, 'issue' => 'CB-1'])
        ->assertOk()->assertSee('Started CB-1. It is now In Progress.');
    expect($status('CB-1'))->toBe(StatusKind::InProgress);
    callTool($this->integration, EndEntryTool::class, ['run' => $run, 'issue' => 'CB-1', 'outcome' => 'closed', 'commit' => 'def5678', 'checks_passed' => true])
        ->assertOk()->assertSee('Ended CB-1 as Closed. It is now Done.');
    expect($status('CB-1'))->toBe(StatusKind::Done)->and($health())->toBe('on_track');

    expect($next())->toBe('CB-2');
    callTool($this->integration, StartEntryTool::class, ['run' => $run, 'issue' => 'CB-2'])->assertOk();
    callTool($this->integration, EndEntryTool::class, [
        'run' => $run, 'issue' => 'CB-2', 'outcome' => 'needs_review', 'question' => 'Which one?', 'checks_passed' => true, 'noticed' => 'It is slow',
    ])->assertOk()->assertSee('Ended CB-2 as Needs review. It is now In Review.');
    expect($status('CB-2'))->toBe(StatusKind::InReview)->and($next())->toBe('CB-3');

    writeNextStep($this->integration);
    callTool($this->integration, EndRunTool::class, ['run' => $run, 'result' => 'finished', 'summary' => 'Two issues'])
        ->assertOk()->assertSee('as Finished. The epic is At risk.');

    expect($health())->toBe('at_risk')->and($status('CB-3'))->toBe(StatusKind::Todo);
    $report = readTool($this->integration, GetRunTool::class, ['run' => $run]);
    expect($report)->toMatchArray([
        'on' => 'CB/booking', 'result' => 'finished', 'author' => 'My Claude · Fable 5.2', 'model' => 'Fable 5.2', 'effort' => 'high',
        'starting_commit' => 'abc1234', 'time_cap_hours' => 3, 'summary' => 'Two issues',
    ])->toHaveKeys(['started_at', 'ended_at'])
        ->and($report['entries'][0])->toMatchArray(['issue' => 'CB-1', 'outcome' => 'closed', 'commit' => 'def5678', 'checks_passed' => true])
        ->and($report['entries'][1])->toMatchArray(['issue' => 'CB-2', 'outcome' => 'needs_review', 'question' => 'Which one?', 'noticed' => 'It is slow']);
});

it('runs a single issue', function () {
    Issue::factory()->for($this->project)->ready()->create();
    $run = startRunOn($this->integration, 'CB-1');

    callTool($this->integration, StartEntryTool::class, ['run' => $run->public_id, 'issue' => 'cb-1'])->assertOk();
    callTool($this->integration, EndEntryTool::class, ['run' => $run->public_id, 'issue' => 'CB-1', 'outcome' => 'closed'])->assertOk();
    writeNextStep($this->integration);
    callTool($this->integration, EndRunTool::class, ['run' => $run->public_id, 'result' => 'finished'])
        ->assertOk()->assertSee("Ended the run {$run->public_id} as Finished.")->assertDontSee('The epic');

    expect($run->fresh())->result->toBe(RunResult::Finished)->author->is($this->integration)->toBeTrue();
});

it('refuses a run on nothing, or without a model', function (array $arguments, string $message) {
    Issue::factory()->for($this->project)->create();

    callTool($this->integration, StartRunTool::class, $arguments)->assertHasErrors([$message]);

    expect(Run::count())->toBe(0);
})->with([
    'no such epic' => [['on' => 'CB/none', 'model' => 'Fable 5.2'], 'There is no epic CB/none.'],
    'no such issue' => [['on' => 'CB-9', 'model' => 'Fable 5.2'], 'There is no issue CB-9.'],
    'no model' => [['on' => 'CB-1'], 'Say which model you are. This integration has no fixed model.'],
]);

it('refuses to start an issue out of turn', function () {
    Epic::factory()->for($this->project)->withIssues(2)->create(['name' => 'Booking']);
    Issue::factory()->for($this->project)->create();
    $onEpic = startRunOn($this->integration, 'CB/booking');
    $onIssue = startRunOn($this->integration, 'CB-3');
    $start = fn (Run $run, string $issue) => callTool($this->integration, StartEntryTool::class, ['run' => $run->public_id, 'issue' => $issue]);

    $start($onEpic, 'CB-2')->assertHasErrors(['CB-2 is not next in the run order. Start CB-1 instead.']);
    $start($onEpic, 'CB-3')->assertHasErrors(['That issue is not part of this run. Only issues in the run order are.']);
    $start($onIssue, 'CB-3')->assertHasErrors(['CB-3 is not marked ready for Claude Code.']);
    $start($onIssue, 'CB-1')->assertHasErrors(['That issue is not part of this run. Start a run on it instead.']);

    expect($onEpic->entries()->count() + $onIssue->entries()->count())->toBe(0);
});

it('refuses an ending that does not fit', function (array $arguments, string $message) {
    Issue::factory()->for($this->project)->ready()->create();
    $run = startRunOn($this->integration, 'CB-1');
    callTool($this->integration, StartEntryTool::class, ['run' => $run->public_id, 'issue' => 'CB-1'])->assertOk();

    callTool($this->integration, EndEntryTool::class, ['run' => $run->public_id, 'issue' => 'CB-1', ...$arguments])->assertHasErrors([$message]);

    expect($run->entries()->sole()->outcome)->toBeNull();
})->with([
    'a review with no question' => [['outcome' => 'needs_review'], 'The question field is required.'],
    'an outcome there is not' => [['outcome' => 'done'], 'outcome must be one of: closed, needs_review, set_aside, stopped.'],
    'an issue not started' => [['outcome' => 'closed', 'issue' => 'CB-2'], 'This run has no entry for CB-2. Start one with start_entry.'],
]);

it('changes a run\'s summary and an entry\'s written parts', function () {
    Issue::factory()->for($this->project)->ready()->create();
    $run = startRunOn($this->integration, 'CB-1');
    callTool($this->integration, StartEntryTool::class, ['run' => $run->public_id, 'issue' => 'CB-1'])->assertOk();

    callTool($this->integration, UpdateRunTool::class, ['run' => $run->public_id, 'summary' => 'So far', 'issue' => 'CB-1', 'noticed' => 'Slow'])
        ->assertOk()->assertSee("{$run->public_id}: changed the summary; changed “Noticed” for CB-1.");

    expect($run->fresh()->summary)->toBe('So far')->and($run->entries()->sole()->noticed)->toBe('Slow');

    callTool($this->integration, UpdateRunTool::class, ['run' => $run->public_id, 'noticed' => 'Fast'])
        ->assertHasErrors(['Name the issue whose entry to change.']);
});

it('takes nothing more once it has ended', function () {
    Issue::factory()->for($this->project)->ready()->create();
    $run = startRunOn($this->integration, 'CB-1');
    $end = fn (string $result) => callTool($this->integration, EndRunTool::class, ['run' => $run->public_id, 'result' => $result]);

    $end('running')->assertHasErrors(['result must be one of: finished, reached_time_cap, stopped.']);
    writeNextStep($this->integration);
    $end('stopped')->assertOk();
    $end('finished')->assertHasErrors(['This run has ended. Start a new run to go on.']);
    callTool($this->integration, StartEntryTool::class, ['run' => $run->public_id, 'issue' => 'CB-1'])
        ->assertHasErrors(['This run has ended.']);

    expect($run->fresh()->result)->toBe(RunResult::Stopped);
});

it('refuses a run there is not', function () {
    callTool($this->integration, GetRunTool::class, ['run' => 'run_x'])->assertHasErrors(['There is no run run_x.']);
});

it('takes the fixed model of an integration over one it states', function () {
    $this->integration->update(['model' => 'Opus 5.6']);
    Issue::factory()->for($this->project)->create();

    callTool($this->integration, StartRunTool::class, ['on' => 'CB-1'])->assertOk()->assertSee('as Opus 5.6.');
    expect(startRunOn($this->integration, 'CB-1')->model)->toBe('Opus 5.6');
});
