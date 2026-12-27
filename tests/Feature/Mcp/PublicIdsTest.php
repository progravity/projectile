<?php

use App\Mcp\Tools;
use App\Models\Epic;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Run;

beforeEach(function () {
    $this->integration = Integration::factory()->create(['role' => 'planner']);
    $this->project = Project::factory()->for($this->integration->account)->create(['prefix' => 'CB']);
    Epic::factory()->for($this->project)->withIssues(1)->create(['name' => 'Booking']);
    Issue::factory()->count(2)->for($this->project)->create();
    $this->id = fn (int $number): string => $this->project->issues()->where('number', $number)->sole()->public_id;
});

it('reads a project and an issue by either form, with the public ID', function () {
    $project = readTool($this->integration, Tools\GetProjectTool::class, ['project' => 'CB']);
    $issue = readTool($this->integration, Tools\GetIssueTool::class, ['issue' => 'CB-1']);

    expect($project)->id->toBe($this->project->public_id)
        ->and(readTool($this->integration, Tools\GetProjectTool::class, ['project' => $project['id']]))->toBe($project)
        ->and($issue)->id->toBe(($this->id)(1))
        ->and(readTool($this->integration, Tools\GetIssueTool::class, ['issue' => $issue['id']]))->toBe($issue);
});

it('leaves public IDs out of lists', function (string $tool, string $list) {
    expect(readTool($this->integration, $tool)[$list][0])->not->toHaveKey('id');
})->with([[Tools\ListProjectsTool::class, 'projects'], [Tools\ListIssuesTool::class, 'issues']]);

it('takes the public ID of a project', function (string $tool, array $arguments) {
    callTool($this->integration, $tool, ['project' => $this->project->public_id, ...$arguments])->assertOk();
})->with([
    [Tools\UpdateProjectTool::class, ['name' => 'New']],
    [Tools\CreateIssueTool::class, ['title' => 'New']],
    [Tools\CreateEpicTool::class, ['name' => 'New', 'summary' => 'New']],
    [Tools\CreateDocumentTool::class, ['title' => 'New']],
    [Tools\ListIssuesTool::class, []],
    [Tools\ListDocumentsTool::class, []],
    [Tools\ListFollowUpsTool::class, []],
    [Tools\AddFollowUpTool::class, ['text' => 'New']],
    [Tools\GetWaitingOnYouTool::class, []],
    [Tools\WritePickUpHereTool::class, ['steps' => [['text' => 'New']]]],
]);

it('takes the public ID of an issue', function (string $tool, array $arguments) {
    callTool($this->integration, $tool, ['issue' => ($this->id)(2), ...$arguments])->assertOk()->assertDontSee('nothing changed');
})->with([
    [Tools\UpdateIssueTool::class, ['title' => 'New']],
    [Tools\AddAgentNoteTool::class, ['note' => 'New']],
    [Tools\AddCommentTool::class, ['body' => 'New']],
    [Tools\ArrangeEpicTool::class, ['epic' => 'CB/booking', 'action' => 'add', 'position' => 1]],
    [Tools\AddFollowUpTool::class, ['project' => 'CB', 'text' => 'New']],
]);

it('edits the text of a project and an issue by public ID', function () {
    foreach ([$this->project->public_id, ($this->id)(1)] as $on) {
        callTool($this->integration, Tools\EditTextTool::class, ['on' => $on, 'part' => 'description', 'action' => 'append', 'text' => 'Added'])
            ->assertOk();
    }

    expect($this->project->fresh()->description)->toBe('Added')
        ->and($this->project->issues()->where('number', 1)->sole()->description)->toBe('Added');
});

it('works an issue in a run by public ID', function () {
    $issue = ($this->id)(1);

    callTool($this->integration, Tools\StartRunTool::class, ['on' => $issue, 'model' => 'Fable 5.2'])->assertOk();
    $run = Run::sole()->public_id;
    callTool($this->integration, Tools\StartEntryTool::class, ['run' => $run, 'issue' => $issue])->assertOk()->assertSee('Started CB-1.');
    callTool($this->integration, Tools\EndEntryTool::class, ['run' => $run, 'issue' => $issue, 'outcome' => 'closed'])->assertOk();
    callTool($this->integration, Tools\UpdateRunTool::class, ['run' => $run, 'issue' => $issue, 'noticed' => 'A thing'])->assertOk();

    expect(Run::sole()->entries()->sole())->noticed->toBe('A thing')->issue->number->toBe(1);
});

it('changes needs named in either form, as the same issue', function () {
    $update = fn (array $arguments) => callTool($this->integration, Tools\UpdateIssueTool::class, ['issue' => 'CB-1', ...$arguments])->assertOk();
    $needs = fn () => $this->project->issues()->where('number', 1)->sole()->needs->pluck('number')->all();

    $update(['needs' => [($this->id)(2), 'CB-3']]);
    expect($needs())->toBe([2, 3]);

    $update(['needs' => ['CB-2', ($this->id)(3)]])->assertSee('nothing changed');

    // One that is both added and removed ends up needed.
    $update(['add_needs' => ['CB-2'], 'remove_needs' => [($this->id)(2), ($this->id)(3)]]);
    expect($needs())->toBe([2]);

    callTool($this->integration, Tools\CreateIssueTool::class, ['project' => 'CB', 'title' => 'New', 'needs' => [($this->id)(1)]])->assertOk();
    expect($this->project->issues()->where('number', 4)->sole()->needs->pluck('number')->all())->toBe([1]);
});
