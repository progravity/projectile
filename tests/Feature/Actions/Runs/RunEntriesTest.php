<?php

use App\Actions\Epics\LeaveIssueOut;
use App\Actions\Issues\AddIssueNeed;
use App\Actions\Issues\ChangeIssueStatus;
use App\Actions\Issues\SetIssueReady;
use App\Actions\Runs\EndRun;
use App\Actions\Runs\RecordRunOutcome;
use App\Actions\Runs\StartRun;
use App\Actions\Runs\StartRunEntry;
use App\Actions\Runs\UpdateRunEntry;
use App\Enums\RunOutcome;
use App\Enums\RunResult;
use App\Enums\StatusKind;
use App\Models\Epic;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Run;
use App\Models\RunEntry;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * A run going on an epic whose run order holds CB-1, CB-2 and so on.
 */
function runOn(int $issues): Run
{
    return Run::factory()->for(
        Epic::factory()->for(Project::factory()->create(['prefix' => 'CB']))->withIssues($issues),
    )->create();
}

it('starts an entry and moves the issue to In Progress', function () {
    $run = runOn(1);

    $entry = app(StartRunEntry::class)->handle($run, 'cb-1');

    expect($entry->fresh())->run_id->toBe($run->id)->account_id->toBe($run->account_id)->outcome->toBeNull()
        ->and($entry->issue->fresh()->status->kind)->toBe(StatusKind::InProgress);
});

it('refuses an issue that is not part of an epic\'s run', function () {
    $run = runOn(1);
    Issue::factory()->for($run->project)->create();
    app(LeaveIssueOut::class)->handle($run->epic, 'CB-1', ['reason' => 'Later']);

    foreach (['CB-1', 'CB-2', 'CB-3'] as $identifier) {
        expect(fn () => app(StartRunEntry::class)->handle($run, $identifier))
            ->toThrow(ValidationException::class, 'That issue is not part of this run.');
    }

    expect(RunEntry::count())->toBe(0);
});

it('works only its own issue in a run on a single issue', function () {
    [$issue, $other] = Issue::factory()->count(2)->ready()->for(Project::factory())->create();
    $run = app(StartRun::class)->handle($issue, User::factory()->create(), ['model' => 'Fable 5.2']);

    expect(fn () => app(StartRunEntry::class)->handle($run, $other->identifier()))
        ->toThrow(ValidationException::class, 'That issue is not part of this run.');
    expect(app(StartRunEntry::class)->handle($run, $issue->identifier())->issue_id)->toBe($issue->id);
});

it('starts only the next issue in an epic\'s run order', function () {
    $run = runOn(3);
    app(SetIssueReady::class)->handle($run->project->issues()->identifiedBy('CB-1')->sole(), false);

    foreach (['CB-1', 'CB-3'] as $identifier) {
        expect(fn () => app(StartRunEntry::class)->handle($run, $identifier))
            ->toThrow(ValidationException::class, "{$identifier} is not next in the run order. Start CB-2 instead.");
    }

    expect(app(StartRunEntry::class)->handle($run, 'CB-2')->issue->number)->toBe(2);
});

it('says why no issue in the run order can start', function () {
    $run = runOn(3);
    app(AddIssueNeed::class)->handle($run->project->issues()->identifiedBy('CB-2')->sole(), 'CB-1');
    app(SetIssueReady::class)->handle($run->project->issues()->identifiedBy('CB-3')->sole(), false);
    app(StartRunEntry::class)->handle($run, 'CB-1');

    expect(fn () => app(StartRunEntry::class)->handle($run, 'CB-2'))->toThrow(
        ValidationException::class,
        'No issue in the run order can start: CB-1 is in In Progress; CB-2 needs CB-1 finished first; CB-3 is not marked ready for Claude Code.',
    );
});

it('starts a single issue only when it is ready and what it needs is finished', function () {
    [$needed, $issue] = Issue::factory()->count(2)->for(Project::factory()->create(['prefix' => 'CB']))->create(['description' => READY_DESCRIPTION]);
    $run = app(StartRun::class)->handle($issue, User::factory()->create(), ['model' => 'Fable 5.2']);
    $start = fn () => app(StartRunEntry::class)->handle($run, 'CB-2');

    expect($start)->toThrow(ValidationException::class, 'CB-2 is not marked ready for Claude Code.');

    app(SetIssueReady::class)->handle($issue, true);
    app(AddIssueNeed::class)->handle($issue, 'CB-1');
    expect($start)->toThrow(ValidationException::class, 'CB-2 needs CB-1 finished first.')
        ->and(RunEntry::count())->toBe(0);

    app(ChangeIssueStatus::class)->handle($needed, StatusKind::Done);
    expect($start()->issue->number)->toBe(2);
});

it('has one entry per issue in a run', function () {
    $run = runOn(1);
    app(StartRunEntry::class)->handle($run, 'CB-1');

    expect(fn () => app(StartRunEntry::class)->handle($run, 'CB-1'))
        ->toThrow(ValidationException::class, 'This run already has an entry for that issue.');
});

it('sets the status of the issue from the outcome', function (RunOutcome $outcome, StatusKind $status) {
    $entry = app(StartRunEntry::class)->handle(runOn(1), 'CB-1');
    $entry->issue->status()->associate($entry->issue->account->statuses()->where('kind', StatusKind::Todo)->sole())->save();

    app(RecordRunOutcome::class)->handle($entry, $outcome, ['question' => 'Which one?']);

    expect($entry->fresh())->outcome->toBe($outcome)->issue->status->kind->toBe($status);
})->with([
    [RunOutcome::Closed, StatusKind::Done],
    [RunOutcome::NeedsReview, StatusKind::InReview],
    [RunOutcome::SetAside, StatusKind::InProgress],
    [RunOutcome::Stopped, StatusKind::InProgress],
]);

it('records everything about an outcome', function () {
    $entry = app(StartRunEntry::class)->handle(runOn(1), 'CB-1');

    app(RecordRunOutcome::class)->handle($entry, RunOutcome::SetAside, [
        'commit' => 'abc1234', 'checks_passed' => false, 'note' => 'side/cb-1',
        'deviations' => 'A', 'noticed' => 'B', 'deploy_notes' => 'C', 'draft_copy' => '    D',
    ]);

    expect($entry->fresh())
        ->commit->toBe('abc1234')->checks_passed->toBeFalse()->note->toBe('side/cb-1')
        ->deviations->toBe('A')->noticed->toBe('B')->deploy_notes->toBe('C')->draft_copy->toBe('    D');
});

it('requires a question for Needs review', function () {
    $entry = app(StartRunEntry::class)->handle(runOn(1), 'CB-1');

    expect(fn () => app(RecordRunOutcome::class)->handle($entry, RunOutcome::NeedsReview, ['question' => ' ']))
        ->toThrow(ValidationException::class, 'The question field is required.');
    expect($entry->fresh())->outcome->toBeNull()->issue->status->kind->toBe(StatusKind::InProgress);
});

it('replaces an outcome recorded earlier in the run, but keeps the written parts', function () {
    $entry = app(StartRunEntry::class)->handle(runOn(1), 'CB-1');
    app(UpdateRunEntry::class)->handle($entry, ['noticed' => 'Kept', 'outcome' => 'closed']);
    expect($entry->fresh())->outcome->toBeNull()->noticed->toBe('Kept');
    app(RecordRunOutcome::class)->handle($entry, RunOutcome::NeedsReview, ['question' => 'Which one?', 'checks_passed' => true]);

    app(RecordRunOutcome::class)->handle($entry, RunOutcome::Closed, ['commit' => 'abc1234']);

    expect($entry->fresh())
        ->outcome->toBe(RunOutcome::Closed)->question->toBeNull()->checks_passed->toBeNull()
        ->commit->toBe('abc1234')->noticed->toBe('Kept');
});

it('takes no entry or outcome once the run has ended', function () {
    $run = runOn(2);
    $entry = app(StartRunEntry::class)->handle($run, 'CB-1');
    app(EndRun::class)->handle($run, RunResult::Stopped);

    expect(fn () => app(StartRunEntry::class)->handle($run, 'CB-2'))->toThrow(ValidationException::class, 'This run has ended.');
    expect(fn () => app(RecordRunOutcome::class)->handle($entry, RunOutcome::Closed))->toThrow(ValidationException::class, 'This run has ended.');
    expect($run->entries()->sole()->outcome)->toBeNull();
});
