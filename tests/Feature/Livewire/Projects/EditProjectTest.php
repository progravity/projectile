<?php

use App\Livewire\Projects\EditProject;
use App\Models\Domain;
use App\Models\Project;
use App\Models\User;
use JamesGifford\Auth\Accounts\Services\AccountService;
use JamesGifford\Auth\SystemRole;
use Livewire\Livewire;

it('saves the project and follows a changed prefix', function () {
    $project = Project::factory()->create(['prefix' => 'AB']);

    Livewire::actingAs($project->account->owner)->test(EditProject::class, ['prefix' => 'AB'])
        ->assertSet('projectForm.name', $project->name)
        ->set('projectForm', ['name' => 'New', 'prefix' => 'CD', 'description' => 'Text'])
        ->call('save')
        ->assertRedirect(route('projects.show', 'CD'));

    expect($project->fresh())->name->toBe('New')->prefix->toBe('CD')->description->toBe('Text');
});

it('adds, renames and removes domains', function () {
    $project = Project::factory()->create();
    $page = Livewire::actingAs($project->account->owner)->test(EditProject::class, ['prefix' => $project->prefix])
        ->set('domainForm.name', 'Biling')
        ->call('addDomain')
        ->assertSet('domainForm.name', '');
    $domain = $project->domains()->sole();

    $page->set("domainNames.{$domain->public_id}", 'Billing')->call('saveDomains')->assertHasNoErrors();
    expect($domain->fresh()->name)->toBe('Billing');

    $page->call('removeDomain', $domain->public_id);
    expect($project->domains()->count())->toBe(0);
});

it('does not reach another project\'s domains', function () {
    $project = Project::factory()->create();
    $domain = Domain::factory()->create(['name' => 'Theirs']);

    Livewire::actingAs($project->account->owner)->test(EditProject::class, ['prefix' => $project->prefix])
        ->set("domainNames.{$domain->public_id}", 'Mine')
        ->call('saveDomains')
        ->call('removeDomain', $domain->public_id)->assertNotFound();

    expect($domain->fresh()?->name)->toBe('Theirs');
});

it('saves no domain name when one is refused', function () {
    $project = Project::factory()->create();
    [$first, $second] = Domain::factory()->count(2)->for($project)->sequence(['name' => 'Billing'], ['name' => 'Email'])->create();

    Livewire::actingAs($project->account->owner)->test(EditProject::class, ['prefix' => $project->prefix])
        ->set("domainNames.{$first->public_id}", 'Payments')->set("domainNames.{$second->public_id}", '')
        ->call('saveDomains')->assertHasErrors("domainNames.{$second->public_id}.name");

    expect($first->fresh()->name)->toBe('Billing');
});

it('overrides the account\'s workflow facts, and inherits those left blank', function () {
    $project = Project::factory()->create();
    $project->account->forceFill(['workflow_facts' => ['main_branch' => 'main', 'final_checks' => 'composer test']])->save();

    Livewire::actingAs($project->account->owner)->test(EditProject::class, ['prefix' => $project->prefix])
        ->assertSet('facts.final_checks', '')
        ->assertSee('composer test')
        ->set('facts.main_branch', 'trunk')
        ->set('facts.final_checks', '  ')
        ->call('saveFacts')
        ->assertHasNoErrors();

    expect($project->fresh()->workflowFacts())->toBe(['main_branch' => 'trunk', 'final_checks' => 'composer test']);
});

it('shows why a workflow fact was refused', function () {
    $project = Project::factory()->create();

    Livewire::actingAs($project->account->owner)->test(EditProject::class, ['prefix' => $project->prefix])
        ->set('facts.main_branch', "one\ntwo")
        ->call('saveFacts')
        ->assertHasErrors('facts.main_branch');
});

it('is closed to a viewer, even with the page already open', function (string $method) {
    $project = Project::factory()->create(['name' => 'Same']);
    $domain = Domain::factory()->for($project)->create(['name' => 'Kept']);
    $member = User::factory()->memberOf($project->account, SystemRole::MEMBER)->create();
    $page = Livewire::actingAs($member)->test(EditProject::class, ['prefix' => $project->prefix]);
    app(AccountService::class)->changeRole($project->account, $member, SystemRole::VIEWER);
    $this->get(route('projects.edit', $project->prefix))->assertForbidden();

    $page->set('projectForm.name', 'Changed')->set('domainForm.name', 'Changed')->set('facts.notes', 'Changed')
        ->call($method)->assertForbidden();

    expect($project->fresh())->name->toBe('Same')->workflow_facts->toBeNull()
        ->and($project->domains()->pluck('name')->all())->toBe([$domain->name]);
})->with(['save', 'saveFacts', 'addDomain', 'saveDomains']);
