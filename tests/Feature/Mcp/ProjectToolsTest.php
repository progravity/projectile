<?php

use App\Actions\PickUp\WritePickUp;
use App\Enums\EpicStatus;
use App\Enums\StatusKind;
use App\Mcp\Tools\CreateProjectTool;
use App\Mcp\Tools\GetAccountTool;
use App\Mcp\Tools\GetProjectTool;
use App\Mcp\Tools\GetWaitingOnYouTool;
use App\Mcp\Tools\ListProjectsTool;
use App\Mcp\Tools\UpdateProjectTool;
use App\Mcp\Tools\WritePickUpHereTool;
use App\Models\Document;
use App\Models\Domain;
use App\Models\Epic;
use App\Models\FollowUp;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\Label;
use App\Models\Project;
use App\Models\Run;

beforeEach(function () {
    $this->integration = Integration::factory()->create(['name' => 'My Claude']);
    $this->account = $this->integration->account;
});

it('gets the statuses and labels', function () {
    $label = Label::factory()->for($this->account)->create(['name' => 'Chore', 'group' => 'Type']);

    $reply = readTool($this->integration, GetAccountTool::class);

    expect($reply['you_are'])->toBe('My Claude')
        ->and(array_column($reply['statuses'], 'kind'))->toBe(array_column(StatusKind::cases(), 'value'))
        ->and($reply['labels'])->toContain(['id' => $label->public_id, 'name' => 'Chore', 'group' => 'Type']);
});

it('lists projects without their descriptions', function () {
    Project::factory()->for($this->account)->create(['name' => 'CodeBearing', 'prefix' => 'CB', 'description' => 'Long']);

    expect(readTool($this->integration, ListProjectsTool::class))
        ->toBe(['projects' => [['prefix' => 'CB', 'name' => 'CodeBearing', 'waiting_on_you' => 0]]]);
});

it('gets a project with its domains, epics and documents', function () {
    $project = Project::factory()->for($this->account)->create(['prefix' => 'CB', 'description' => 'What it is']);
    $domain = Domain::factory()->for($project)->create(['name' => 'Billing']);
    Epic::factory()->for($project)->create(['name' => 'Online booking', 'outcome' => 'Not sent']);
    $document = Document::factory()->for($project)->for($this->account)->create(['title' => 'Decisions', 'body' => 'Not sent']);

    expect(readTool($this->integration, GetProjectTool::class, ['project' => 'cb']))->toBe([
        'id' => $project->public_id,
        'prefix' => 'CB',
        'name' => $project->name,
        'description' => 'What it is',
        'domains' => [['id' => $domain->public_id, 'name' => 'Billing']],
        'epics' => [['epic' => 'CB/online-booking', 'name' => 'Online booking', 'status' => 'planned']],
        'documents' => [['id' => $document->public_id, 'title' => 'Decisions']],
    ]);
});

it('creates a project with domains', function () {
    callTool($this->integration, CreateProjectTool::class, [
        'name' => 'CodeBearing', 'prefix' => 'CB', 'domains' => ['Billing', 'Search'],
    ])->assertOk()->assertSee('Created the project CB: CodeBearing.');

    expect($this->account->projects()->sole()->domains->pluck('name')->all())->toBe(['Billing', 'Search']);
});

it('creates nothing when part of a project is refused', function () {
    callTool($this->integration, CreateProjectTool::class, [
        'name' => 'CodeBearing', 'prefix' => 'CB', 'domains' => ['Billing', 'Billing'],
    ])->assertHasErrors(['The name has already been taken.']);

    expect(Project::count())->toBe(0);
});

it('refuses a prefix that cannot be used', function () {
    callTool($this->integration, CreateProjectTool::class, ['name' => 'CodeBearing', 'prefix' => 'c1'])
        ->assertHasErrors(['The prefix must be 2 to 5 capital letters.']);
});

it('changes a project and its domains, and says what changed', function () {
    $project = Project::factory()->for($this->account)->create(['name' => 'Old', 'prefix' => 'CB', 'description' => 'Kept']);
    [$renamed, $removed] = Domain::factory()->count(2)->for($project)->sequence(['name' => 'Billing'], ['name' => 'Search'])->create();

    callTool($this->integration, UpdateProjectTool::class, [
        'project' => 'CB',
        'name' => 'New',
        'rename_domains' => [['id' => $renamed->public_id, 'name' => 'Payments']],
        'remove_domains' => [$removed->public_id],
        'add_domains' => ['Search'],
    ])->assertOk()->assertSee(
        'CB: changed the name from “Old” to “New”; removed the domain “Search”; renamed the domain “Billing” to “Payments”; added the domain “Search”.',
    );

    expect($project->fresh())->name->toBe('New')->description->toBe('Kept')
        ->domains->pluck('name')->all()->toBe(['Payments', 'Search']);
});

it('refuses what a project cannot take', function (array $arguments, string $message) {
    $project = Project::factory()->for($this->account)->create(['prefix' => 'CB']);
    Issue::factory()->for($project)->create();

    callTool($this->integration, UpdateProjectTool::class, $arguments)->assertHasErrors([$message]);
})->with([
    'a project there is not' => [['project' => 'XX'], 'There is no project XX. list_projects shows the prefixes.'],
    'a new prefix once it has issues' => [['project' => 'CB', 'prefix' => 'CD'], 'The prefix cannot change once the project has issues.'],
    'a domain it does not have' => [['project' => 'CB', 'remove_domains' => ['domain_x']], 'CB has no domain domain_x. get_project lists its domains.'],
]);

it('refuses to read a project there is not', function () {
    callTool($this->integration, GetProjectTool::class, ['project' => 'XX'])->assertHasErrors(['There is no project XX.']);
});

it('lists each project\'s first step that is not done, and how much is waiting', function () {
    $project = Project::factory()->for($this->account)->create(['prefix' => 'CB']);
    app(WritePickUp::class)->handle($project, $this->account->owner, ['steps' => [['text' => 'Pull', 'is_done' => true], ['text' => 'Try it']]]);
    FollowUp::factory()->for($project)->create();

    expect(readTool($this->integration, ListProjectsTool::class)['projects'][0])->toMatchArray(['next_step' => 'Try it', 'waiting_on_you' => 1]);
});

it('gets what is next up, each epic\'s health and progress, and the latest run', function () {
    $project = Project::factory()->for($this->account)->create(['prefix' => 'CB']);
    $epic = Epic::factory()->for($project)->withIssues(2)->create(['name' => 'Booking', 'status' => EpicStatus::InProgress]);
    [$first, $second] = $project->issues()->orderBy('number')->get();
    $first->status()->associate($this->account->statuses()->where('kind', StatusKind::Done)->sole())->save();
    $second->update(['is_ready' => false]);
    $run = Run::factory()->for($epic)->create();

    $reply = readTool($this->integration, GetProjectTool::class, ['project' => 'CB']);

    expect($reply['next_up'])->toBe([[
        'issue' => 'CB-2', 'title' => $second->title, 'epic' => 'CB/booking', 'cannot_start' => 'CB-2 is not marked ready for Claude Code',
    ]])
        ->and($reply['epics'][0])->toMatchArray(['health' => 'on_track', 'progress' => '1 of 2'])
        ->and($reply['latest_run'])->toBe($run->public_id);
});

it('says when nothing waits, and refuses a Pick up here with no steps', function () {
    Project::factory()->for($this->account)->create(['prefix' => 'CB']);

    callTool($this->integration, GetWaitingOnYouTool::class, ['project' => 'CB'])->assertOk()->assertSee('Nothing in CB is waiting.');
    callTool($this->integration, WritePickUpHereTool::class, ['project' => 'CB', 'steps' => []])->assertHasErrors(['Give at least one step.']);
});
