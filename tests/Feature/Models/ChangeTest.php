<?php

use App\Actions\Documents\UpdateDocument;
use App\Actions\Epics\AddIssueToEpic;
use App\Actions\Issues\ChangeIssueStatus;
use App\Actions\Issues\SetIssueReady;
use App\Actions\Issues\UpdateIssue;
use App\Actions\Runs\RecordRunOutcome;
use App\Actions\Runs\StartRunEntry;
use App\Enums\RunOutcome;
use App\Enums\StatusKind;
use App\Mcp\Tools\CreateIssueTool;
use App\Mcp\Tools\UpdateIssueTool;
use App\Models\Change;
use App\Models\Document;
use App\Models\Epic;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Run;
use App\Support\CurrentAuthor;
use Illuminate\Database\Eloquent\Model;

/**
 * What a record's history says, oldest first.
 *
 * @return list<string>
 */
function historyOf(Model $record): array
{
    return $record->history()->get()->reverse()->pluck('what')->values()->all();
}

it('records who changed what and when', function () {
    $this->freezeSecond();
    $issue = Issue::factory()->create(['title' => 'Old']);
    $integration = Integration::factory()->for($issue->account)->create();

    $this->actingAs($issue->account->owner);
    app(UpdateIssue::class)->handle($issue, ['title' => 'New']);
    $this->travel(5)->minutes();
    callTool($integration, UpdateIssueTool::class, ['issue' => $issue->identifier(), 'status' => 'done'])->assertOk();

    [$byIntegration, $byUser, $creation] = $issue->history()->with('author')->get()->all();
    expect($creation->what)->toBe('created the issue')
        ->and($byUser)->what->toBe('changed the title from “Old” to “New”')->account_id->toBe($issue->account_id)
        ->author->is($issue->account->owner)->toBeTrue()
        ->and($byIntegration)->what->toBe('changed the status from “Backlog” to “Done”')
        ->author->is($integration)->toBeTrue()
        ->and($byIntegration->created_at->equalTo($byUser->created_at->addMinutes(5)))->toBeTrue();
});

it('records what an integration creates as its own', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    $integration = Integration::factory()->for($project->account)->create();

    callTool($integration, CreateIssueTool::class, ['project' => 'CB', 'title' => 'One'])->assertOk();

    expect($project->issues()->sole()->history()->sole()->author->is($integration))->toBeTrue();
});

it('goes back to the user once a tool call is over', function () {
    $integration = Integration::factory()->create();
    $this->actingAs($integration->account->owner);

    expect(fn () => app(CurrentAuthor::class)->actAs($integration, fn () => throw new LogicException))->toThrow(LogicException::class)
        ->and(app(CurrentAuthor::class)->get()->is($integration->account->owner))->toBeTrue();
});

it('records nothing when nothing changes', function () {
    $issue = Issue::factory()->create(['title' => 'Same'])->fresh();
    $before = Change::count();

    app(UpdateIssue::class)->handle($issue, ['title' => 'Same']);
    app(SetIssueReady::class)->handle($issue, false);
    app(ChangeIssueStatus::class)->handle($issue, StatusKind::Backlog);

    expect(Change::count())->toBe($before);
});

it('names a changed long text without repeating it', function () {
    $document = Document::factory()->create();

    app(UpdateDocument::class)->handle($document, ['body' => 'Much text']);

    expect(historyOf($document))->toBe(['created the document', 'changed the body']);
});

it('records changes around an issue on the epic and the run they belong to', function () {
    $epic = Epic::factory()->for(Project::factory()->create(['prefix' => 'CB']))->create();
    $issue = Issue::factory()->for($epic->project)->ready()->status(StatusKind::Todo)->create();
    app(AddIssueToEpic::class)->handle($epic, 'CB-1');
    $run = Run::factory()->for($epic)->create();
    app(RecordRunOutcome::class)->handle(app(StartRunEntry::class)->handle($run, 'CB-1'), RunOutcome::Closed, ['commit' => 'abc1234', 'noticed' => 'Slow']);

    expect(historyOf($epic))->toBe(['created the epic', 'added CB-1 to the run order'])
        ->and(historyOf($run))->toBe(['started the run', 'started CB-1', 'ended CB-1 as Closed', 'changed “Noticed” for CB-1'])
        ->and(historyOf($issue))->toBe([
            'created the issue', 'changed the status from “Todo” to “In Progress”', 'changed the status from “In Progress” to “Done”',
        ]);
});

it('is shown on the page of an issue, epic, document and run', function (Closure $record, Closure $url) {
    $record = $record();
    $integration = Integration::factory()->for($record->account)->create(['name' => 'My Claude']);
    app(CurrentAuthor::class)->actAs($integration, fn () => Change::record($record, 'changed <b>something</b>'));

    $this->actingAs($record->account->owner)->get($url($record))->assertOk()
        ->assertSeeInOrder(['History', 'My Claude', 'Changed &lt;b&gt;something&lt;/b&gt;'], escape: false);
})->with([
    'issue' => [fn () => Issue::factory()->create(), fn (Issue $issue) => route('issues.show', $issue->identifier())],
    'epic' => [fn () => Epic::factory()->create(), fn (Epic $epic) => route('epics.show', $epic)],
    'document' => [fn () => Document::factory()->create(), fn (Document $document) => route('documents.show', $document)],
    'run' => [fn () => Run::factory()->create(), fn (Run $run) => route('runs.show', $run)],
]);
