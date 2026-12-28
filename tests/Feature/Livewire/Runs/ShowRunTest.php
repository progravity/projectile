<?php

use App\Actions\Runs\EndRun;
use App\Actions\Runs\RecordRunOutcome;
use App\Actions\Runs\StartRun;
use App\Actions\Runs\StartRunEntry;
use App\Enums\RunOutcome;
use App\Enums\RunResult;
use App\Models\Epic;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Run;
use App\Models\User;

it('shows the facts, the entries with their outcomes, and the written parts', function () {
    $epic = Epic::factory()->for(Project::factory()->create(['prefix' => 'CB']))->withIssues(2)->create(['name' => 'Local demo']);
    $author = User::factory()->create(['name' => 'Ada Example']);
    $this->travelTo('2027-01-02 09:00:00');
    $run = app(StartRun::class)->handle($epic, $author, [
        'model' => 'Fable 5.2', 'effort' => 'extra high', 'starting_commit' => 'abc1234', 'time_cap_hours' => 3,
    ]);
    app(RecordRunOutcome::class)->handle(app(StartRunEntry::class)->handle($run, 'CB-1'), RunOutcome::Closed, [
        'commit' => 'def5678', 'checks_passed' => true, 'deviations' => 'Part *one*', 'noticed' => 'Part *two*',
        'deploy_notes' => 'Part *three*', 'draft_copy' => 'Part *four* <script>one()</script>',
    ]);
    app(RecordRunOutcome::class)->handle(app(StartRunEntry::class)->handle($run, 'CB-2'), RunOutcome::Stopped, ['note' => 'No keys']);
    $this->travelTo('2027-01-02 11:30:00');
    app(EndRun::class)->handle($run, RunResult::ReachedTimeCap, ['summary' => 'It went **well** <script>two()</script>']);

    $this->actingAs($epic->account->owner)->get("/runs/{$run->public_id}")
        ->assertSee(['Run on Local demo, Jan 2, 2027', 'It closed 1 issue and was blocked on 1, then reached its time cap.', 'Reached the time cap', 'Ada Example', 'Fable 5.2', 'extra high', 'abc1234', '3 hours'])
        ->assertSee(['Sat, Jan 2, 2027 9:00 AM', 'Sat, Jan 2, 2027 11:30 AM'])
        ->assertSeeInOrder(['CB-1', 'Closed', 'passed', 'def5678', 'CB-2', 'Stopped', 'Blocked by', 'No keys'])
        ->assertSee(['<strong>well</strong>', '<em>one</em>', '<em>two</em>', '<em>three</em>', '<em>four</em>'], escape: false)
        ->assertDontSee(['<script>one()', '<script>two()'], escape: false);
});

it('shows a run on a single issue that has only started', function () {
    $issue = Issue::factory()->for(Project::factory()->create(['prefix' => 'CB']))->create(['title' => 'Fix the page']);
    $run = app(StartRun::class)->handle($issue, $issue->account->owner, ['model' => 'Fable 5.2']);

    $this->actingAs($issue->account->owner)->get("/runs/{$run->public_id}")
        ->assertSee(['CB-1 Fix the page', 'Running', 'Not yet', 'No summary yet.', 'It has not started on an issue.']);
});

it('returns 404 for another account\'s run, or by its integer ID', function () {
    $run = Run::factory()->create();

    $this->actingAs($run->account->owner)->get("/runs/{$run->id}")->assertNotFound();
    $this->actingAs(User::factory()->withAccount()->create())->get("/runs/{$run->public_id}")->assertNotFound();
});

it('sends guests to sign in', function () {
    $this->get('/runs/'.Run::factory()->create()->public_id)->assertRedirect(route('login'));
});

it('says how it went in one sentence', function (RunResult $result, array $outcomes, string $sentence) {
    $epic = Epic::factory()->withIssues(count($outcomes))->create();
    $run = Run::factory()->for($epic)->create();
    foreach ($outcomes as $outcome) {
        $entry = app(StartRunEntry::class)->handle($run, $epic->fresh()->nextIssue()->identifier());
        $outcome && app(RecordRunOutcome::class)->handle($entry, $outcome, match ($outcome) {
            RunOutcome::Closed => ['checks_passed' => true, 'commit' => 'abc1234'],
            RunOutcome::NeedsReview => ['question' => 'Which color?'],
            default => ['note' => 'There are no keys'],
        });
    }
    $result === RunResult::Running || app(EndRun::class)->handle($run, $result);

    $this->actingAs($epic->account->owner)->get("/runs/{$run->public_id}")->assertSee($sentence);
})->with([
    'finished' => [RunResult::Finished, [RunOutcome::Closed, RunOutcome::Closed, RunOutcome::NeedsReview], 'It closed 2 issues and left 1 for review.'],
    'finished with every outcome' => [RunResult::Finished, [RunOutcome::Closed, RunOutcome::NeedsReview, RunOutcome::SetAside, RunOutcome::Stopped], 'It closed 1 issue, left 1 for review, set 1 aside and was blocked on 1.'],
    'reached its time cap' => [RunResult::ReachedTimeCap, [RunOutcome::Closed, RunOutcome::Closed], 'It closed 2 issues, then reached its time cap.'],
    'reached its time cap with an issue unfinished' => [RunResult::ReachedTimeCap, [RunOutcome::Closed, null], 'It closed 1 issue and left 1 unfinished, then reached its time cap.'],
    'stopped' => [RunResult::Stopped, [RunOutcome::Closed, RunOutcome::Stopped], 'It closed 1 issue and was blocked on 1, then stopped early.'],
    'stopped before any issue' => [RunResult::Stopped, [], 'It stopped without working on an issue.'],
    'running' => [RunResult::Running, [RunOutcome::Closed, null], 'It closed 1 issue so far, and is still running.'],
]);
