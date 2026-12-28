<?php

use App\Actions\Integrations\SetIntegrationModel;
use App\Actions\Issues\AddComment;
use App\Mcp\Tools;
use App\Models\Comment;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Run;

beforeEach(function () {
    $this->integration = Integration::factory()->create(['name' => 'My Claude']);
    $this->project = Project::factory()->for($this->integration->account)->create(['prefix' => 'CB']);
});

/**
 * Comment on CB-1 through the tool, and give the comment's byline.
 */
function bylineOfComment(Integration $integration): ?string
{
    callTool($integration, Tools\AddCommentTool::class, ['issue' => 'CB-1', 'body' => 'Seen'])->assertOk();

    return Comment::query()->latest('id')->firstOrFail()->byline();
}

it('names the integration alone while its model is not known', function () {
    Issue::factory()->for($this->project)->create();

    expect(bylineOfComment($this->integration))->toBe('My Claude');
});

it('names the fixed model, and keeps the one it was written with', function () {
    Issue::factory()->for($this->project)->create();
    app(SetIntegrationModel::class)->handle($this->integration, ['model' => 'Fable 5.2']);

    expect(bylineOfComment($this->integration))->toBe('My Claude · Fable 5.2');

    app(SetIntegrationModel::class)->handle($this->integration, ['model' => 'Opus 5.6']);
    expect(Comment::sole()->byline())->toBe('My Claude · Fable 5.2');
});

it('names the model of the run something was written in, until the run ends', function () {
    Issue::factory()->for($this->project)->create();
    callTool($this->integration, Tools\StartRunTool::class, ['on' => 'CB-1', 'model' => 'Fable 5.2'])->assertOk();
    $other = Integration::factory()->for($this->integration->account)->create(['name' => 'Other']);

    expect(bylineOfComment($this->integration))->toBe('My Claude · Fable 5.2')
        ->and(bylineOfComment($other))->toBe('Other');

    Run::sole()->forceFill(['ended_at' => now()])->save();
    expect(bylineOfComment($this->integration))->toBe('My Claude');
});

it('uses the run a call names over a later one', function () {
    Issue::factory()->count(2)->for($this->project)->create();
    callTool($this->integration, Tools\StartRunTool::class, ['on' => 'CB-1', 'model' => 'Fable 5.2'])->assertOk();
    callTool($this->integration, Tools\StartRunTool::class, ['on' => 'CB-2', 'model' => 'Opus 5.6'])->assertOk();
    $first = Run::query()->orderBy('id')->firstOrFail();

    callTool($this->integration, Tools\UpdateRunTool::class, ['run' => $first->public_id, 'summary' => 'So far'])->assertOk();

    expect($first->history()->firstOrFail())->what->toBe('changed the summary')->byline()->toBe('My Claude · Fable 5.2');
});

it('gives everything an integration writes a byline', function (string $tool, array $arguments, Closure $written) {
    $this->integration->update(['model' => 'Fable 5.2']);
    Issue::factory()->for($this->project)->create();

    callTool($this->integration, $tool, $arguments)->assertOk();

    expect($written($this->project)->byline())->toBe('My Claude · Fable 5.2');
})->with([
    'an issue' => [Tools\CreateIssueTool::class, ['project' => 'CB', 'title' => 'New'], fn (Project $project) => $project->issues()->latest('id')->first()],
    'an epic' => [Tools\CreateEpicTool::class, ['project' => 'CB', 'name' => 'New', 'summary' => 'New'], fn (Project $project) => $project->epics()->sole()],
    'a document' => [Tools\CreateDocumentTool::class, ['project' => 'CB', 'title' => 'New'], fn (Project $project) => $project->documents()->sole()],
    'a run' => [Tools\StartRunTool::class, ['on' => 'CB-1'], fn (Project $project) => $project->runs()->sole()],
    'a follow-up' => [Tools\AddFollowUpTool::class, ['project' => 'CB', 'text' => 'New'], fn (Project $project) => $project->followUps()->sole()],
    'Pick up here' => [Tools\WritePickUpHereTool::class, ['project' => 'CB', 'steps' => [['text' => 'New']]], fn (Project $project) => $project->pickUpList()->sole()],
    'a change' => [Tools\AddAgentNoteTool::class, ['issue' => 'CB-1', 'note' => 'New'], fn (Project $project) => $project->issues()->sole()->history()->first()],
]);

it('names a person alone', function () {
    $issue = Issue::factory()->for($this->project)->create();
    $owner = $issue->account->owner;

    expect(app(AddComment::class)->handle($issue, $owner, ['body' => 'Seen'])->byline())->toBe($owner->name);
});

it('is shown on pages and in tools', function () {
    $this->integration->update(['model' => 'Fable 5.2']);
    callTool($this->integration, Tools\CreateIssueTool::class, ['project' => 'CB', 'title' => 'New'])->assertOk();
    bylineOfComment($this->integration);

    $this->actingAs($this->project->account->owner)->get('/issues/CB-1')
        ->assertSeeInOrder(['CB-1 New', 'Comments', 'My Claude (Fable 5.2)', 'History', 'My Claude (Fable 5.2)', 'Written by My Claude (Fable 5.2)']);
    $issue = readTool($this->integration, Tools\GetIssueTool::class, ['issue' => 'CB-1', 'with' => ['comments']]);
    expect($issue['author'])->toBe('My Claude · Fable 5.2')
        ->and($issue['comments'][0]['author'])->toBe('My Claude · Fable 5.2');
});
