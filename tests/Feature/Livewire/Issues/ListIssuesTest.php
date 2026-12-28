<?php

use App\Enums\StatusKind;
use App\Livewire\Issues\ListIssues;
use App\Models\Domain;
use App\Models\Issue;
use App\Models\Project;
use App\Models\User;
use JamesGifford\Auth\SystemRole;
use Livewire\Livewire;

it('lists the project\'s issues and no other project\'s', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    Issue::factory()->for($project)->create(['title' => 'Fix the page']);
    Issue::factory()->for(Project::factory()->for($project->account)->create())->create(['title' => 'Elsewhere']);

    $this->actingAs($project->account->owner)->get('/projects/cb/issues')
        ->assertSee(['CB-1', 'Fix the page'])->assertDontSee('Elsewhere');
    $this->actingAs(owner())->get('/projects/CB/issues')->assertNotFound();
});

it('starts a new issue from the account\'s template', function () {
    $project = Project::factory()->create();
    $project->account->forceFill(['issue_template' => "## Why\n"])->save();

    Livewire::actingAs($project->account->owner)->test(ListIssues::class, ['prefix' => $project->prefix])
        ->assertSet('issueForm.description', "## Why\n");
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
        ->test(ListIssues::class, ['prefix' => $project->prefix])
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
        ->test(ListIssues::class, ['prefix' => $project->prefix])
        ->set('ready', 'no')
        ->assertSee('Rough')
        ->assertDontSee('Prepared');
});

it('groups issues by status, with Done and Canceled folded until they are opened', function () {
    $project = Project::factory()->create();
    foreach (StatusKind::cases() as $status) {
        Issue::factory()->for($project)->status($status)->create(['title' => "An issue called {$status->value}"]);
    }

    Livewire::actingAs($project->account->owner)->test(ListIssues::class, ['prefix' => $project->prefix])
        ->assertSeeInOrder(['called in_review', 'called in_progress', 'called todo', 'called backlog'])
        ->assertDontSee(['called done', 'called canceled'])
        ->call('toggle', 'done')->assertSee('called done')->assertDontSee('called canceled')
        ->call('toggle', 'done')->assertDontSee('called done')
        ->set('status', 'canceled')->assertSee('called canceled');
});

it('shows the first 50 issues of a status, then all of them', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    Issue::factory()->count(51)->for($project)->create();

    Livewire::actingAs($project->account->owner)->test(ListIssues::class, ['prefix' => 'CB'])
        ->assertSee(['CB-51', 'Show all 51'])->assertDontSeeHtml('/issues/CB-1"')
        ->call('showAll', 'backlog')
        ->assertSeeHtml('/issues/CB-1"')->assertDontSee('Show all 51');
});

it('creates an issue and opens it', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);

    Livewire::actingAs($project->account->owner)->test(ListIssues::class, ['prefix' => 'CB'])
        ->set('issueForm', ['title' => 'Fix it', 'description' => 'How'])
        ->call('createIssue')
        ->assertRedirect(route('issues.show', 'CB-1'));

    expect($project->issues()->sole())->title->toBe('Fix it')->description->toBe('How');
});

it('refuses a new issue by a viewer', function () {
    $project = Project::factory()->create();
    $viewer = User::factory()->memberOf($project->account, SystemRole::VIEWER)->create();

    Livewire::actingAs($viewer)->test(ListIssues::class, ['prefix' => $project->prefix])
        ->assertDontSee('Add an issue')
        ->set('issueForm.title', 'Mine')
        ->call('createIssue')
        ->assertForbidden();

    expect($project->issues()->count())->toBe(0);
});
