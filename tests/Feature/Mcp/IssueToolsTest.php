<?php

use App\Actions\Epics\SetIssueMilestone;
use App\Actions\Issues\AddIssueNeed;
use App\Actions\Runs\StartRun;
use App\Actions\Runs\StartRunEntry;
use App\Enums\StatusKind;
use App\Mcp\Tools\AddAgentNoteTool;
use App\Mcp\Tools\AddCommentTool;
use App\Mcp\Tools\CreateIssueTool;
use App\Mcp\Tools\GetIssueTool;
use App\Mcp\Tools\ListIssuesTool;
use App\Mcp\Tools\UpdateIssueTool;
use App\Models\Domain;
use App\Models\Epic;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\Label;
use App\Models\Project;

beforeEach(function () {
    $this->integration = Integration::factory()->create(['name' => 'My Claude']);
    $this->account = $this->integration->account;
    $this->project = Project::factory()->for($this->account)->create(['prefix' => 'CB']);
});

/**
 * The identifiers list_issues finds.
 *
 * @param  array<string, mixed>  $filters
 * @return list<string>
 */
function foundIssues(Integration $integration, array $filters): array
{
    return array_column(readTool($integration, ListIssuesTool::class, $filters)['issues'] ?? [], 'issue');
}

it('filters issues', function () {
    $epic = Epic::factory()->for($this->project)->withIssues(1)->create(['name' => 'Booking']);
    $label = Label::factory()->for($this->account)->create();
    $domain = Domain::factory()->for($this->project)->create();
    Issue::factory()->for($this->project)->hasAttached($label)->create(['domain_id' => $domain->id, 'title' => 'Fix the slow page']);
    Issue::factory()->for(Project::factory()->for($this->account)->create(['prefix' => 'XX']))->create(['title' => 'Slow']);

    $found = fn (array $filters) => foundIssues($this->integration, $filters);

    expect($found([]))->toBe(['XX-1', 'CB-2', 'CB-1'])
        ->and($found(['project' => 'CB']))->toBe(['CB-2', 'CB-1'])
        ->and($found(['epic' => $epic->reference()]))->toBe(['CB-1'])
        ->and($found(['status' => 'todo']))->toBe(['CB-1'])
        ->and($found(['ready' => true]))->toBe(['CB-1'])
        ->and($found(['ready' => false]))->toBe(['XX-1', 'CB-2'])
        ->and($found(['label' => $label->public_id]))->toBe(['CB-2'])
        ->and($found(['domain' => $domain->public_id]))->toBe(['CB-2'])
        ->and($found(['title' => 'page SLOW']))->toBe(['CB-2'])
        ->and($found(['project' => 'XX', 'status' => 'todo']))->toBe([]);
});

it('lists issues 50 at a time, without descriptions', function () {
    Issue::factory()->count(51)->for($this->project)->create(['title' => 'One', 'description' => 'Not sent']);

    $first = readTool($this->integration, ListIssuesTool::class);
    $second = readTool($this->integration, ListIssuesTool::class, ['page' => 2]);

    expect($first['issues'])->toHaveCount(50)->{0}->toBe(['issue' => 'CB-51', 'title' => 'One', 'status' => 'backlog', 'ready' => false])
        ->and($first)->toMatchArray(['total' => 51, 'next_page' => 2])
        ->and($second['issues'])->toHaveCount(1)
        ->and($second)->not->toHaveKey('next_page');
});

it('refuses a filter that names nothing', function (array $filter, string $message) {
    callTool($this->integration, ListIssuesTool::class, $filter)->assertHasErrors([$message]);
})->with([
    [['project' => 'XX'], 'There is no project XX.'],
    [['epic' => 'CB/none'], 'There is no epic CB/none.'],
    [['label' => 'label_x'], 'There is no label label_x. get_account lists the labels.'],
    [['domain' => 'domain_x'], 'There is no domain domain_x. get_project lists the domains.'],
    [['status' => 'finished'], 'status must be one of: backlog, todo, in_progress, in_review, done, canceled.'],
]);

it('gets an issue, with its comments and runs only on request', function () {
    $epic = Epic::factory()->for($this->project)->withIssues(1)->create(['name' => 'Booking']);
    $issue = $this->project->issues()->sole();
    $issue->update(['description' => "Line one\n\nLine “two”", 'agent_notes' => '- Careful']);
    callTool($this->integration, AddCommentTool::class, ['issue' => 'CB-1', 'body' => 'A comment']);
    $run = app(StartRun::class)->handle($epic, $this->integration, ['model' => 'Fable 5.2']);
    app(StartRunEntry::class)->handle($run, 'CB-1');

    $plain = readTool($this->integration, GetIssueTool::class, ['issue' => 'cb-1']);
    $full = readTool($this->integration, GetIssueTool::class, ['issue' => 'CB-1', 'with' => ['comments', 'runs']]);

    expect($plain)->toMatchArray([
        'issue' => 'CB-1', 'status' => 'in_progress', 'ready' => true, 'description' => "Line one\n\nLine “two”",
        'agent_notes' => '- Careful', 'epic' => ['epic' => 'CB/booking', 'position' => 1],
    ])->not->toHaveKeys(['comments', 'runs'])
        ->and($full['comments'][0])->toMatchArray(['author' => 'My Claude', 'body' => 'A comment'])
        ->and($full['runs'])->toBe([['run' => $run->public_id, 'author' => 'My Claude · Fable 5.2']]);
});

it('creates an issue as the integration, in the backlog', function () {
    callTool($this->integration, CreateIssueTool::class, ['project' => 'CB', 'title' => 'Fix it', 'description' => 'How'])
        ->assertOk()->assertSee('Created CB-1: Fix it.');

    expect($this->project->issues()->sole())
        ->description->toBe('How')->status->kind->toBe(StatusKind::Backlog)
        ->author->is($this->integration)->toBeTrue();
});

it('creates an issue with everything set', function () {
    $epic = Epic::factory()->for($this->project)->withIssues(1)->create(['name' => 'Booking']);
    $milestone = $epic->milestones()->make(['name' => 'First'])->forceFill(['account_id' => $this->account->id]);
    $milestone->save();
    $label = Label::factory()->for($this->account)->create();
    $domain = Domain::factory()->for($this->project)->create();

    callTool($this->integration, CreateIssueTool::class, [
        'project' => 'CB', 'title' => 'Next', 'description' => READY_DESCRIPTION, 'status' => 'todo', 'labels' => [$label->public_id], 'domain' => $domain->public_id,
        'ready' => true, 'epic' => 'CB/booking', 'milestone' => $milestone->public_id, 'needs' => ['CB-1'],
    ])->assertOk();

    expect($this->project->issues()->where('number', 2)->sole())
        ->status->kind->toBe(StatusKind::Todo)->is_ready->toBeTrue()->domain_id->toBe($domain->id)
        ->labels->modelKeys()->toBe([$label->id])
        ->needs->pluck('number')->all()->toBe([1])
        ->epicIssue->position->toBe(2)
        ->epicIssue->milestone_id->toBe($milestone->id);
});

it('creates no issue when part of it is refused', function () {
    callTool($this->integration, CreateIssueTool::class, ['project' => 'CB', 'title' => 'Next', 'labels' => ['label_x']])
        ->assertHasErrors(['Choose from the account\'s labels. get_account lists the labels.']);

    expect(Issue::count())->toBe(0);
});

it('changes only what it is given, and says what changed', function () {
    [$found, $bug, $feature] = Label::factory()->count(3)->for($this->account)->sequence(
        ['name' => 'New'], ['name' => 'Bug!', 'group' => 'Kind'], ['name' => 'Feature!', 'group' => 'Kind'],
    )->create();
    Issue::factory()->count(3)->for($this->project)->create(['title' => 'Old', 'description' => 'Kept']);
    $issue = $this->project->issues()->where('number', 3)->sole();
    $issue->labels()->attach([$found->id, $bug->id]);
    app(AddIssueNeed::class)->handle($issue, 'CB-1');

    callTool($this->integration, UpdateIssueTool::class, [
        'issue' => 'CB-3', 'title' => 'New title', 'status' => 'done', 'labels' => [$found->public_id, $feature->public_id], 'needs' => ['cb-2'],
    ])->assertOk()->assertSee('CB-3: changed the title from “Old” to “New title”; changed the status from “Backlog” to “Done”; '
        .'added the label “Feature!”; removed the label “Bug!”; removed the need for CB-1; added a need for CB-2.');

    expect($issue->fresh())->description->toBe('Kept')->needs->pluck('number')->all()->toBe([2]);
});

it('adds and removes single labels and needs, and keeps the others', function () {
    [$kept, $bug, $feature] = Label::factory()->count(3)->for($this->account)->sequence(
        ['name' => 'Kept'], ['name' => 'Bug!', 'group' => 'Kind'], ['name' => 'Feature!', 'group' => 'Kind'],
    )->create();
    $issue = Issue::factory()->count(4)->for($this->project)->create()->last();
    $issue->labels()->attach([$kept->id, $bug->id]);
    app(AddIssueNeed::class)->handle($issue, 'CB-1');
    app(AddIssueNeed::class)->handle($issue, 'CB-2');

    callTool($this->integration, UpdateIssueTool::class, [
        'issue' => 'CB-4', 'add_labels' => [$feature->public_id], 'add_needs' => ['cb-3'], 'remove_needs' => ['cb-1'],
    ])->assertOk()->assertSee('CB-4: added the label “Feature!”; removed the label “Bug!”; removed the need for CB-1; added a need for CB-3.');
    callTool($this->integration, UpdateIssueTool::class, ['issue' => 'CB-4', 'remove_labels' => [$feature->public_id]])
        ->assertOk()->assertSee('CB-4: removed the label “Feature!”.');

    expect($issue->fresh())
        ->labels->modelKeys()->toBe([$kept->id])
        ->needs->pluck('number')->all()->toEqualCanonicalizing([2, 3]);
});

it('says when nothing changed', function () {
    Issue::factory()->for($this->project)->create(['title' => 'Same']);

    callTool($this->integration, UpdateIssueTool::class, ['issue' => 'CB-1', 'title' => 'Same', 'needs' => [], 'epic' => null])
        ->assertOk()->assertSee('CB-1: nothing changed.');
});

it('moves an issue between epics and out of one', function () {
    Epic::factory()->for($this->project)->withIssues(1)->create(['name' => 'First']);
    $second = Epic::factory()->for($this->project)->withIssues(1)->create(['name' => 'Second']);

    callTool($this->integration, UpdateIssueTool::class, ['issue' => 'CB-1', 'epic' => 'CB/second'])->assertOk();
    expect($second->runOrder()->with('issue')->get()->pluck('issue.number')->all())->toBe([2, 1]);

    callTool($this->integration, UpdateIssueTool::class, ['issue' => 'CB-1', 'epic' => null])->assertOk();
    expect($second->epicIssues()->count())->toBe(1);
});

it('clears a domain and a milestone', function () {
    $epic = Epic::factory()->for($this->project)->withIssues(1)->create();
    $milestone = $epic->milestones()->make(['name' => 'First'])->forceFill(['account_id' => $this->account->id]);
    $milestone->save();
    app(SetIssueMilestone::class)->handle($epic, 'CB-1', $milestone->public_id);
    $issue = $this->project->issues()->sole();
    $issue->domain()->associate(Domain::factory()->for($this->project)->create())->save();

    callTool($this->integration, UpdateIssueTool::class, ['issue' => 'CB-1', 'domain' => null, 'milestone' => null])->assertOk();

    expect($issue->fresh())->domain_id->toBeNull()->epicIssue->milestone_id->toBeNull();
});

it('refuses what an issue cannot take, and changes none of it', function (array $arguments, string $message) {
    $issues = Issue::factory()->count(2)->for($this->project)->create(['title' => 'Old']);
    app(AddIssueNeed::class)->handle($issues[0], 'CB-2');

    callTool($this->integration, UpdateIssueTool::class, ['issue' => 'CB-2', 'title' => 'New', ...$arguments])
        ->assertHasErrors([$message]);

    expect($issues[1]->fresh()->title)->toBe('Old');
})->with([
    'an issue there is not' => [['issue' => 'CB-9'], 'There is no issue CB-9. Name an issue like CB-24, or find it with list_issues.'],
    'a need that goes in a circle' => [['needs' => ['CB-1']], 'CB-1 already needs CB-2'],
    'an added need that goes in a circle' => [['add_needs' => ['CB-1']], 'CB-1 already needs CB-2'],
    'a need to remove that there is not' => [['remove_needs' => ['CB-9']], 'There is no issue CB-9.'],
    'a label to remove that there is not' => [['remove_labels' => ['label_x']], 'Choose from the account\'s labels. get_account lists the labels.'],
    'all labels and single ones' => [['labels' => [], 'add_labels' => []], 'Send labels to replace all of them, or add_labels and remove_labels to change some, not both.'],
    'all needs and single ones' => [['needs' => [], 'remove_needs' => []], 'Send needs to replace all of them, or add_needs and remove_needs to change some, not both.'],
    'a milestone without an epic' => [['milestone' => 'mile_x'], 'CB-2 is in no epic, so it has no milestone. Give the epic too.'],
    'a domain there is not' => [['domain' => 'domain_x'], 'Choose one of the project\'s domains. get_project lists the domains.'],
]);

it('adds a line to the agent notes', function (?string $notes, string $line, string $expected) {
    $issue = Issue::factory()->for($this->project)->create(['agent_notes' => $notes, 'description' => 'Kept']);

    callTool($this->integration, AddAgentNoteTool::class, ['issue' => 'CB-1', 'note' => $line])
        ->assertOk()->assertSee('CB-1: added a line to the agent notes.');

    expect($issue->fresh())->agent_notes->toBe($expected)->description->toBe('Kept');
})->with([
    'the first' => [null, 'One', '- One'],
    'another' => ["- One\n", 'Two', "- One\n- Two"],
    'a list item already' => ['- One', '- Two', "- One\n- Two"],
]);

it('refuses an agent note that is not one line', function (string $note) {
    $issue = Issue::factory()->for($this->project)->create();

    callTool($this->integration, AddAgentNoteTool::class, ['issue' => 'CB-1', 'note' => $note])
        ->assertHasErrors(['The note must be one line. Add each line in its own call.']);

    expect($issue->fresh()->agent_notes)->toBeNull();
})->with(['two lines' => "One\nTwo", 'none' => ' ']);

it('comments as the integration', function () {
    $issue = Issue::factory()->for($this->project)->create();

    callTool($this->integration, AddCommentTool::class, ['issue' => 'CB-1', 'body' => 'Looks **right**'])
        ->assertOk()->assertSee('CB-1: added a comment.');

    expect($issue->comments()->sole())->body->toBe('Looks **right**')->author->is($this->integration)->toBeTrue();
});

it('refuses an empty comment', function () {
    Issue::factory()->for($this->project)->create();

    callTool($this->integration, AddCommentTool::class, ['issue' => 'CB-1', 'body' => ' '])
        ->assertHasErrors(['The body field is required.']);
});
