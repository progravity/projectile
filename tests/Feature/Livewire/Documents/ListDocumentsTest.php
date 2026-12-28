<?php

use App\Livewire\Documents\ListDocuments;
use App\Models\Document;
use App\Models\Project;
use App\Models\User;
use JamesGifford\Auth\SystemRole;
use Livewire\Livewire;

it('lists the project\'s documents by title', function () {
    $project = Project::factory()->create();
    foreach (['Specs', 'Decisions'] as $title) {
        Document::factory()->for($project->account)->for($project)->create(['title' => $title]);
    }
    Document::factory()->for($project->account)->create(['title' => 'Of the account']);

    $this->actingAs($project->account->owner)->get(route('projects.documents', $project->prefix))
        ->assertSeeInOrder(['Decisions', 'Specs'])->assertDontSee('Of the account');
});

it('creates a document in the project', function () {
    $project = Project::factory()->create();

    Livewire::actingAs($project->account->owner)->test(ListDocuments::class, ['prefix' => $project->prefix])
        ->set('documentForm.title', 'Decisions')
        ->call('createDocument')
        ->assertRedirect(route('documents.show', Document::sole()));

    expect($project->documents()->sole()->title)->toBe('Decisions');
});

it('refuses a new document by a viewer', function () {
    $project = Project::factory()->create();
    $viewer = User::factory()->memberOf($project->account, SystemRole::VIEWER)->create();

    Livewire::actingAs($viewer)->test(ListDocuments::class, ['prefix' => $project->prefix])
        ->assertDontSee('Add document')
        ->set('documentForm.title', 'Changed')->call('createDocument')
        ->assertForbidden();

    expect(Document::count())->toBe(0);
});
