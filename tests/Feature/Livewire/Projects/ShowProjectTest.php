<?php

use App\Actions\Runs\EndRun;
use App\Enums\EpicStatus;
use App\Enums\RunResult;
use App\Enums\StatusKind;
use App\Livewire\Projects\ShowProject;
use App\Models\Document;
use App\Models\Domain;
use App\Models\Epic;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Run;
use App\Models\User;
use JamesGifford\Auth\SystemRole;
use Livewire\Livewire;

it('shows the project at its prefix', function () {
    $project = Project::factory()->create(['name' => 'CodeBearing', 'prefix' => 'CB', 'description' => 'It is **good**. <script>bad()</script>']);
    Domain::factory()->for($project)->create(['name' => 'Billing']);
    Document::factory()->for($project->account)->for($project)->create(['title' => 'Decisions']);
    Issue::factory()->for($project)->create(['title' => 'Fix the page']);

    $this->actingAs($project->account->owner)->get('/projects/CB')
        ->assertSee(['CodeBearing', 'Billing', 'Decisions', 'CB-1', 'Fix the page'])
        ->assertSee('<strong>good</strong>', escape: false)
        ->assertDontSee('<script>bad()', escape: false);
});

it('returns 404 for another account\'s project', function () {
    Project::factory()->create(['prefix' => 'CB']);

    $this->actingAs(User::factory()->withAccount()->create())->get('/projects/CB')->assertNotFound();
});

it('shows each account its own project when both use a prefix', function () {
    Project::factory()->create(['name' => 'Theirs', 'prefix' => 'CB']);
    $mine = Project::factory()->create(['name' => 'Mine', 'prefix' => 'CB']);

    $this->actingAs($mine->account->owner)->get('/projects/CB')->assertSee('Mine')->assertDontSee('Theirs');
});

it('sends guests to sign in', function () {
    Project::factory()->create(['prefix' => 'CB']);

    $this->get('/projects/CB')->assertRedirect(route('login'));
});

it('filters issues', function (string $filter, Closure $value) {
    $project = Project::factory()->create();
    $domain = Domain::factory()->for($project)->create();
    $match = Issue::factory()->for($project)->status(StatusKind::Todo)->ready()->create(['title' => 'Wanted', 'domain_id' => $domain->id]);
    $match->labels()->attach($project->account->labels()->where('name', 'Bug')->sole());
    $other = Issue::factory()->for($project)->create(['title' => 'Unwanted']);
    $other->labels()->attach($project->account->labels()->where('name', 'Idea')->sole());

    Livewire::actingAs($project->account->owner)
        ->withQueryParams([$filter => $value($project, $domain)])
        ->test(ShowProject::class, ['prefix' => $project->prefix])
        ->assertSee('Wanted')
        ->assertDontSee('Unwanted')
        ->set($filter, '')
        ->assertSee(['Wanted', 'Unwanted']);
})->with([
    'by status' => ['status', fn () => 'todo'],
    'by label' => ['label', fn (Project $project) => $project->account->labels()->where('name', 'Bug')->sole()->public_id],
    'by domain' => ['domain', fn (Project $project, Domain $domain) => $domain->public_id],
    'by ready' => ['ready', fn () => 'yes'],
]);

it('filters to issues that are not ready', function () {
    $project = Project::factory()->create();
    Issue::factory()->for($project)->ready()->create(['title' => 'Prepared']);
    Issue::factory()->for($project)->create(['title' => 'Rough']);

    Livewire::actingAs($project->account->owner)
        ->test(ShowProject::class, ['prefix' => $project->prefix])
        ->set('ready', 'no')
        ->assertSee('Rough')
        ->assertDontSee('Prepared');
});

it('returns to the first page of issues when a filter changes', function () {
    $project = Project::factory()->create();
    Issue::factory()->count(51)->for($project)->create();

    Livewire::actingAs($project->account->owner)
        ->test(ShowProject::class, ['prefix' => $project->prefix])
        ->call('gotoPage', 2)
        ->set('status', 'backlog')
        ->assertSee("{$project->prefix}-51");
});

it('saves the project and follows a changed prefix', function () {
    $project = Project::factory()->create(['prefix' => 'AB']);

    Livewire::actingAs($project->account->owner)->test(ShowProject::class, ['prefix' => 'AB'])
        ->call('edit')
        ->assertSet('projectForm.name', $project->name)
        ->set('projectForm', ['name' => 'New', 'prefix' => 'CD', 'description' => 'Text'])
        ->call('save')
        ->assertRedirect(route('projects.show', 'CD'));

    expect($project->fresh())->name->toBe('New')->prefix->toBe('CD')->description->toBe('Text');
});

it('adds, renames and removes domains', function () {
    $project = Project::factory()->create();
    $page = Livewire::actingAs($project->account->owner)->test(ShowProject::class, ['prefix' => $project->prefix])
        ->call('edit')
        ->set('domainForm.name', 'Biling')
        ->call('addDomain')
        ->assertSet('domainForm.name', '');
    $domain = $project->domains()->sole();

    $page->set("domainNames.{$domain->public_id}", 'Billing')->call('renameDomain', $domain->public_id);
    expect($domain->fresh()->name)->toBe('Billing');

    $page->call('removeDomain', $domain->public_id);
    expect($project->domains()->count())->toBe(0);
});

it('does not reach another project\'s domains', function (string $method) {
    $project = Project::factory()->create();
    $domain = Domain::factory()->create(['name' => 'Theirs']);

    Livewire::actingAs($project->account->owner)->test(ShowProject::class, ['prefix' => $project->prefix])
        ->set("domainNames.{$domain->public_id}", 'Mine')
        ->call($method, $domain->public_id)
        ->assertNotFound();

    expect($domain->fresh()->name)->toBe('Theirs');
})->with(['renameDomain', 'removeDomain']);

it('creates an issue and opens it', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);

    Livewire::actingAs($project->account->owner)->test(ShowProject::class, ['prefix' => 'CB'])
        ->set('issueForm', ['title' => 'Fix it', 'description' => 'How'])
        ->call('createIssue')
        ->assertRedirect(route('issues.show', 'CB-1'));

    expect($project->issues()->sole())->title->toBe('Fix it')->description->toBe('How');
});

it('creates a document in the project', function () {
    $project = Project::factory()->create();

    Livewire::actingAs($project->account->owner)->test(ShowProject::class, ['prefix' => $project->prefix])
        ->set('documentForm.title', 'Decisions')
        ->call('createDocument')
        ->assertRedirect(route('documents.show', Document::sole()));

    expect($project->documents()->sole()->title)->toBe('Decisions');
});

it('refuses every change by a viewer', function (string $method, array $arguments = []) {
    $project = Project::factory()->create(['name' => 'Same']);
    $viewer = User::factory()->memberOf($project->account, SystemRole::VIEWER)->create();

    Livewire::actingAs($viewer)->test(ShowProject::class, ['prefix' => $project->prefix])
        ->set('projectForm', ['name' => 'Changed', 'prefix' => 'XX'])
        ->set('issueForm.title', 'Changed')
        ->set('documentForm.title', 'Changed')
        ->set('domainForm.name', 'Changed')
        ->call($method)
        ->assertForbidden();

    expect($project->fresh()->name)->toBe('Same')
        ->and($project->issues()->count() + $project->documents()->count() + $project->domains()->count())->toBe(0);
})->with(['save', 'addDomain', 'createIssue', 'createDocument']);

it('lists the project\'s epics with their status, health and progress', function () {
    $project = Project::factory()->create();
    $epic = Epic::factory()->for($project)->withIssues(3)->create(['name' => 'Local demo', 'status' => EpicStatus::Completed]);
    $project->issues()->first()->status()->associate($project->account->statuses()->where('kind', StatusKind::Done)->sole())->save();
    app(EndRun::class)->handle(Run::factory()->for($epic)->create(), RunResult::Stopped);
    Epic::factory()->for($project)->withIssues(2)->create(['name' => 'Second epic']);
    Epic::factory()->for(Project::factory()->for($project->account))->create(['name' => 'Elsewhere']);

    $this->actingAs($project->account->owner)->get(route('projects.show', $project->prefix))
        ->assertSeeInOrder(['Second epic', 'Planned', 'No runs yet', '0 of 2 finished', 'Local demo', 'Completed', 'Off track', '1 of 3 finished'])
        ->assertDontSee('Elsewhere');
});

it('creates an epic by the signed-in user and opens it', function () {
    $project = Project::factory()->create();

    $page = Livewire::actingAs($project->account->owner)->test(ShowProject::class, ['prefix' => $project->prefix])
        ->set('epicForm', ['name' => 'Local demo', 'summary' => ''])
        ->call('createEpic')
        ->assertHasErrors('epicForm.summary')
        ->set('epicForm.summary', 'One line')
        ->call('createEpic');

    $epic = Epic::sole();
    $page->assertRedirect(route('epics.show', $epic));
    expect($epic)->project_id->toBe($project->id)->author->is($project->account->owner)->toBeTrue();
});

it('refuses a new epic by a viewer', function () {
    $project = Project::factory()->create();
    $viewer = User::factory()->memberOf($project->account, SystemRole::VIEWER)->create();

    Livewire::actingAs($viewer)->test(ShowProject::class, ['prefix' => $project->prefix])
        ->assertDontSee('Add an epic')
        ->set('epicForm', ['name' => 'Local demo', 'summary' => 'One line'])
        ->call('createEpic')
        ->assertForbidden();

    expect(Epic::count())->toBe(0);
});
