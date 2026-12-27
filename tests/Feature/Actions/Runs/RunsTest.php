<?php

use App\Actions\Runs\EndRun;
use App\Actions\Runs\StartRun;
use App\Actions\Runs\UpdateRun;
use App\Enums\EpicStatus;
use App\Enums\RunResult;
use App\Models\Epic;
use App\Models\Issue;
use App\Models\Run;
use App\Models\User;
use Illuminate\Validation\ValidationException;

it('starts a run on an epic as Running, with its author and facts', function () {
    $this->freezeSecond();
    $epic = Epic::factory()->create();
    $author = User::factory()->create();

    $run = app(StartRun::class)->handle($epic, $author, [
        'model' => 'Fable 5.2', 'effort' => 'high', 'starting_commit' => 'abc1234', 'time_cap_hours' => 2,
    ]);

    expect($run->fresh())
        ->epic_id->toBe($epic->id)
        ->issue_id->toBeNull()
        ->account_id->toBe($epic->account_id)
        ->project_id->toBe($epic->project_id)
        ->result->toBe(RunResult::Running)
        ->model->toBe('Fable 5.2')
        ->effort->toBe('high')
        ->starting_commit->toBe('abc1234')
        ->time_cap_hours->toBe(2)
        ->started_at->equalTo(now())->toBeTrue()
        ->ended_at->toBeNull()
        ->author->is($author)->toBeTrue();
});

it('starts a run on a single issue', function () {
    $issue = Issue::factory()->create();

    $run = app(StartRun::class)->handle($issue, User::factory()->create(), ['model' => 'Fable 5.2']);

    expect($run->fresh())->issue_id->toBe($issue->id)->epic_id->toBeNull()->project_id->toBe($issue->project_id);
});

it('requires a model', function () {
    expect(fn () => app(StartRun::class)->handle(Epic::factory()->create(), User::factory()->create(), []))
        ->toThrow(ValidationException::class, 'The model field is required.');
    expect(Run::count())->toBe(0);
});

it('takes the epic\'s time cap when it has none of its own', function () {
    $epic = Epic::factory()->create(['time_cap_hours' => 4]);

    $run = app(StartRun::class)->handle($epic, User::factory()->create(), ['model' => 'Fable 5.2']);

    expect($run->time_cap_hours)->toBe(4);
});

it('moves only a planned epic to In Progress when a run starts', function (EpicStatus $before, EpicStatus $after) {
    $epic = Epic::factory()->create(['status' => $before]);

    app(StartRun::class)->handle($epic, User::factory()->create(), ['model' => 'Fable 5.2']);

    expect($epic->fresh()->status)->toBe($after);
})->with([
    'planned' => [EpicStatus::Planned, EpicStatus::InProgress],
    'completed' => [EpicStatus::Completed, EpicStatus::Completed],
    'canceled' => [EpicStatus::Canceled, EpicStatus::Canceled],
]);

it('fills in only the given facts as a run goes', function () {
    $run = Run::factory()->create(['effort' => 'high']);

    app(UpdateRun::class)->handle($run, ['summary' => 'So **far**', 'result' => 'finished']);

    expect($run->fresh())->summary->toBe('So **far**')->effort->toBe('high')->result->toBe(RunResult::Running);
});

it('ends a run with a result, time and summary', function (RunResult $result) {
    $this->freezeSecond();
    $run = Run::factory()->create();

    app(EndRun::class)->handle($run, $result, ['summary' => 'All of it']);

    expect($run->fresh())
        ->result->toBe($result)
        ->summary->toBe('All of it')
        ->ended_at->equalTo(now())->toBeTrue();
})->with([RunResult::Finished, RunResult::ReachedTimeCap, RunResult::Stopped]);

it('keeps the summary when a run ends without one', function () {
    $run = Run::factory()->create(['summary' => 'So far']);

    app(EndRun::class)->handle($run, RunResult::Finished);

    expect($run->fresh()->summary)->toBe('So far');
});

it('refuses to end a run as Running, or twice', function () {
    $run = Run::factory()->create();
    $end = app(EndRun::class);

    expect(fn () => $end->handle($run, RunResult::Running))->toThrow(ValidationException::class, 'Choose how the run ended.');

    $end->handle($run, RunResult::Finished);
    expect(fn () => $end->handle($run, RunResult::Stopped))->toThrow(ValidationException::class, 'This run has ended.');
    expect($run->fresh()->result)->toBe(RunResult::Finished);
});

it('does not complete an epic when its run ends', function () {
    $epic = Epic::factory()->create();
    $run = app(StartRun::class)->handle($epic, User::factory()->create(), ['model' => 'Fable 5.2']);

    app(EndRun::class)->handle($run, RunResult::Finished);

    expect($epic->fresh()->status)->toBe(EpicStatus::InProgress);
});
