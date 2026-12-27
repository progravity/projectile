<?php

use App\Actions\Issues\ChangeIssueStatus;
use App\Actions\Runs\RecordRunOutcome;
use App\Actions\Runs\StartRun;
use App\Actions\Runs\StartRunEntry;
use App\Enums\RunOutcome;
use App\Enums\StatusKind;
use App\Models\Issue;
use App\Models\Project;
use App\Models\User;

it('refuses to delete an issue', function () {
    $issue = Issue::factory()->create();

    expect(fn () => $issue->delete())->toThrow(LogicException::class);
    $this->assertModelExists($issue);
});

it('is found by its identifier', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    Issue::factory()->for($project)->create();
    $issue = Issue::factory()->for($project)->create();

    expect($issue->identifier())->toBe('CB-2')
        ->and($project->account->issues()->identifiedBy('cb-2')->sole()->is($issue))->toBeTrue();
});

it('is not found by anything else', function (string $identifier) {
    $project = Project::factory()->create(['prefix' => 'CB']);
    Issue::factory()->for($project)->create();

    expect($project->account->issues()->identifiedBy($identifier)->exists())->toBeFalse();
})->with(['another number' => 'CB-2', 'another prefix' => 'CD-1', 'a leading zero' => 'CB-01', 'no number' => 'CB', 'empty' => '', 'trailing text' => 'CB-1x']);

it('is finished without a run only when it is done', function (StatusKind $kind) {
    expect(Issue::factory()->status($kind)->create()->isFinished())->toBe($kind === StatusKind::Done);
})->with(StatusKind::cases());

it('is finished in review when the checks of its latest run passed', function (array $checks, bool $finished) {
    $issue = Issue::factory()->ready()->create();

    foreach ($checks as $passed) {
        $run = app(StartRun::class)->handle($issue, User::factory()->create(), ['model' => 'Fable 5.2']);
        $entry = app(StartRunEntry::class)->handle($run, $issue->identifier());
        app(RecordRunOutcome::class)->handle($entry, RunOutcome::NeedsReview, ['question' => 'Which one?', 'checks_passed' => $passed]);
    }

    expect($issue->fresh()->isFinished())->toBe($finished);
    app(ChangeIssueStatus::class)->handle($issue, StatusKind::InProgress);
    expect($issue->fresh()->isFinished())->toBeFalse();
})->with([
    'passed' => [[true], true],
    'failed' => [[false], false],
    'not recorded' => [[null], false],
    'passed after failing' => [[false, true], true],
    'failed after passing' => [[true, false], false],
]);
