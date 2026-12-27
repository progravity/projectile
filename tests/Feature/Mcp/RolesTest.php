<?php

use App\Actions\Epics\AddMilestone;
use App\Actions\Issues\AddIssueNeed;
use App\Enums\StatusKind;
use App\Mcp\Servers\ProjectileServer;
use App\Mcp\Tools;
use App\Models\Change;
use App\Models\Document;
use App\Models\Epic;
use App\Models\FollowUp;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\Label;
use App\Models\Project;
use App\Models\Run;

/*
 * One project with an epic of two issues, a third issue in no epic, and a run
 * by the owner.
 */
beforeEach(function () {
    $this->builder = Integration::factory()->builder()->create(['name' => 'Claude Code', 'model' => 'Fable 5.2']);
    $this->planner = Integration::factory()->for($this->builder->account)->create(['name' => 'Claude chat']);
    $this->project = Project::factory()->for($this->builder->account)->create(['prefix' => 'CB']);
    $this->epic = Epic::factory()->for($this->project)->withIssues(2)->create(['name' => 'Booking', 'outcome' => 'Old']);
    $issue = Issue::factory()->for($this->project)->create(['description' => READY_DESCRIPTION, 'agent_notes' => 'Old']);
    app(AddIssueNeed::class)->handle($issue, 'CB-1');
    $this->ids = [
        'label' => Label::factory()->for($this->builder->account)->create()->public_id,
        'document' => Document::factory()->for($this->builder->account)->for($this->project)->create()->public_id,
        'milestone' => app(AddMilestone::class)->handle($this->epic, ['name' => 'First'])->public_id,
        'followUp' => FollowUp::factory()->for($this->project)->create()->public_id,
        'run' => Run::factory()->for($this->epic)->create()->public_id,
    ];
});

/**
 * Put the test's own IDs where a colon marks one.
 *
 * @param  array<string, mixed>  $arguments
 * @param  array<string, string>  $ids
 * @return array<string, mixed>
 */
function withIds(array $arguments, array $ids): array
{
    array_walk_recursive($arguments, function (mixed &$value) use ($ids): void {
        $value = is_string($value) && str_starts_with($value, ':') ? $ids[substr($value, 1)] : $value;
    });

    return $arguments;
}

/**
 * What a Builder is refused, each a call a Planner may make.
 *
 * @return array<string, array{class-string, array<string, mixed>}>
 */
function plannersCalls(): array
{
    $update = fn (array $change) => [Tools\UpdateIssueTool::class, ['issue' => 'CB-3', ...$change]];
    $create = fn (array $fact) => [Tools\CreateIssueTool::class, ['project' => 'CB', 'title' => 'New', 'description' => READY_DESCRIPTION, ...$fact]];
    $append = fn (string $on, string $part) => [Tools\EditTextTool::class, ['on' => $on, 'part' => $part, 'action' => 'append', 'text' => 'New']];

    return [
        'an issue\'s title' => $update(['title' => 'New']),
        'an issue\'s description' => $update(['description' => 'New']),
        'part of an issue\'s description' => $append('CB-3', 'description'),
        'part of an issue\'s agent notes' => $append('CB-3', 'agent_notes'),
        'an issue\'s status' => $update(['status' => 'done']),
        'an issue\'s labels' => $update(['labels' => [':label']]),
        'a label more on an issue' => $update(['add_labels' => [':label']]),
        'an issue\'s ready flag' => $update(['ready' => true]),
        'an issue\'s epic' => $update(['epic' => 'CB/booking']),
        'an issue\'s milestone' => [Tools\UpdateIssueTool::class, ['issue' => 'CB-1', 'milestone' => ':milestone']],
        'an issue\'s needs' => $update(['needs' => ['CB-2']]),
        'a need less on an issue' => $update(['remove_needs' => ['CB-1']]),
        'the status of a new issue' => $create(['status' => 'todo']),
        'the labels of a new issue' => $create(['labels' => [':label']]),
        'the ready flag of a new issue' => $create(['ready' => true]),
        'the epic of a new issue' => $create(['epic' => 'CB/booking']),
        'the milestone of a new issue' => $create(['epic' => 'CB/booking', 'milestone' => ':milestone']),
        'the needs of a new issue' => $create(['needs' => ['CB-1']]),
        'a new project' => [Tools\CreateProjectTool::class, ['name' => 'New', 'prefix' => 'NEW']],
        'a project' => [Tools\UpdateProjectTool::class, ['project' => 'CB', 'name' => 'New']],
        'a project\'s workflow facts' => [Tools\UpdateProjectTool::class, ['project' => 'CB', 'workflow' => ['notes' => 'New']]],
        'part of a project\'s description' => $append('CB', 'description'),
        'a new epic' => [Tools\CreateEpicTool::class, ['project' => 'CB', 'name' => 'New', 'summary' => 'New']],
        'an epic' => [Tools\UpdateEpicTool::class, ['epic' => 'CB/booking', 'status' => 'canceled']],
        'part of an epic\'s outcome' => $append('CB/booking', 'outcome'),
        'a run order' => [Tools\ArrangeEpicTool::class, ['epic' => 'CB/booking', 'issue' => 'CB-2', 'action' => 'move', 'position' => 1]],
        'a new document' => [Tools\CreateDocumentTool::class, ['project' => 'CB', 'title' => 'New']],
        'a document' => [Tools\UpdateDocumentTool::class, ['document' => ':document', 'title' => 'New']],
        'whether a document is featured' => [Tools\UpdateDocumentTool::class, ['document' => ':document', 'featured' => true]],
        'part of a document' => $append(':document', 'body'),
        'a follow-up it would close as handled' => [Tools\CloseFollowUpTool::class, ['follow_up' => ':followUp', 'as' => 'handled']],
        'a follow-up it would turn into an issue' => [Tools\CloseFollowUpTool::class, ['follow_up' => ':followUp', 'as' => 'issue']],
        'a run another author started' => [Tools\UpdateRunTool::class, ['run' => ':run', 'summary' => 'New']],
        'the end of a run another author started' => [Tools\EndRunTool::class, ['run' => ':run', 'result' => 'stopped']],
        'an entry in a run another author started' => [Tools\StartEntryTool::class, ['run' => ':run', 'issue' => 'CB-1']],
    ];
}

it('refuses a Builder what is the planner\'s to change', function (string $tool, array $arguments) {
    $before = Change::count();

    callTool($this->builder, $tool, withIds($arguments, $this->ids))
        ->assertHasErrors(['Your role, Builder, does not allow', 'Ask the planner to do it.']);

    expect(Change::count())->toBe($before)->and(Issue::count())->toBe(3)->and(Project::count())->toBe(1);
})->with(plannersCalls());

it('lets a Planner change all of it', function (string $tool, array $arguments) {
    $before = Change::count();

    callTool($this->planner, $tool, withIds($arguments, $this->ids))->assertOk();

    expect(Change::count())->toBeGreaterThan($before);
})->with(plannersCalls());

it('lets a Builder read everything', function (string $tool, array $arguments) {
    callTool($this->builder, $tool, withIds($arguments, $this->ids))->assertOk();
})->with([
    [Tools\GetAccountTool::class, []],
    [Tools\ListProjectsTool::class, []],
    [Tools\GetProjectTool::class, ['project' => 'CB']],
    [Tools\ListIssuesTool::class, []],
    [Tools\GetIssueTool::class, ['issue' => 'CB-1']],
    [Tools\GetEpicTool::class, ['epic' => 'CB/booking']],
    [Tools\GetNextIssueTool::class, ['epic' => 'CB/booking']],
    [Tools\ListDocumentsTool::class, []],
    [Tools\GetDocumentTool::class, ['document' => ':document']],
    [Tools\GetRunTool::class, ['run' => ':run']],
    [Tools\GetWaitingOnYouTool::class, ['project' => 'CB']],
    [Tools\ListFollowUpsTool::class, []],
]);

it('lets a Builder add notes, comments, follow-ups and Pick up here', function (string $tool, array $arguments) {
    $before = Change::count();

    callTool($this->builder, $tool, $arguments)->assertOk();

    expect(Change::count())->toBeGreaterThan($before);
})->with([
    [Tools\AddAgentNoteTool::class, ['issue' => 'CB-1', 'note' => 'New']],
    [Tools\AddCommentTool::class, ['issue' => 'CB-1', 'body' => 'New']],
    [Tools\AddFollowUpTool::class, ['project' => 'CB', 'text' => 'New']],
    [Tools\WritePickUpHereTool::class, ['project' => 'CB', 'steps' => [['text' => 'New']]]],
]);

it('labels an issue a Builder creates Found, in the backlog and not ready', function () {
    callTool($this->builder, Tools\CreateIssueTool::class, ['project' => 'CB', 'title' => 'New', 'description' => READY_DESCRIPTION])->assertOk();

    expect($this->project->issues()->where('number', 4)->sole())
        ->labels->pluck('name')->all()->toBe(['Found'])
        ->status->kind->toBe(StatusKind::Backlog)
        ->is_ready->toBeFalse();
});

it('does not label an issue a Planner creates', function () {
    callTool($this->planner, Tools\CreateIssueTool::class, ['project' => 'CB', 'title' => 'New'])->assertOk();

    expect($this->project->issues()->where('number', 4)->sole()->labels)->toBeEmpty();
});

it('tells an integration its role and fixed model', function () {
    expect(readTool($this->builder, Tools\GetAccountTool::class))->toMatchArray(['role' => 'builder', 'model' => 'Fable 5.2'])
        ->and(readTool($this->planner, Tools\GetAccountTool::class))->toMatchArray(['role' => 'planner'])->not->toHaveKey('model');
});

it('has no tool that sets a role or a fixed model', function () {
    $arguments = collect((new ReflectionClass(ProjectileServer::class))->getDefaultProperties()['tools'])
        ->flatMap(fn (string $tool) => array_keys((array) app($tool)->toArray()['inputSchema']['properties']))->unique();

    expect($arguments->intersect(['role', 'integration', 'fixed_model'])->all())->toBe([]);
});
