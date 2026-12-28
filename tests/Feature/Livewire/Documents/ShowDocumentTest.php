<?php

use App\Livewire\Documents\ShowDocument;
use App\Models\Document;
use App\Models\Project;
use App\Models\User;
use JamesGifford\Auth\SystemRole;
use Livewire\Livewire;

it('shows the document at its public ID', function () {
    $document = Document::factory()->create(['title' => 'Decisions', 'body' => "## One\n\n<script>bad()</script>"]);

    $this->actingAs($document->account->owner)->get("/documents/{$document->public_id}")
        ->assertSee('Decisions')
        ->assertSee('<h2>One</h2>', escape: false)
        ->assertDontSee('<script>bad()', escape: false);
});

it('returns 404 for a document that is not the account\'s, or by its integer ID', function () {
    $document = Document::factory()->create();

    $this->actingAs($document->account->owner)->get("/documents/{$document->id}")->assertNotFound();
    $this->actingAs(User::factory()->withAccount()->create())
        ->get("/documents/{$document->public_id}")->assertNotFound();
});

it('sends guests to sign in', function () {
    $document = Document::factory()->create();

    $this->get("/documents/{$document->public_id}")->assertRedirect(route('login'));
});

it('saves the document', function () {
    $document = Document::factory()->create();

    Livewire::actingAs($document->account->owner)->test(ShowDocument::class, ['documentId' => $document->public_id])
        ->call('edit')
        ->assertSet('documentForm.title', $document->title)
        ->set('documentForm', ['title' => 'New', 'body' => 'Text'])
        ->call('save')
        ->assertSee(['New', 'Text']);

    expect($document->fresh())->title->toBe('New')->body->toBe('Text');
});

it('refuses a change by a viewer', function () {
    $document = Document::factory()->create(['title' => 'Same']);
    $viewer = User::factory()->memberOf($document->account, SystemRole::VIEWER)->create();

    Livewire::actingAs($viewer)->test(ShowDocument::class, ['documentId' => $document->public_id])
        ->assertDontSee('Edit document')
        ->set('documentForm.title', 'Changed')
        ->call('save')
        ->assertForbidden();

    expect($document->fresh()->title)->toBe('Same');
});

it('features a document on its project\'s home page, and stops', function () {
    $project = Project::factory()->create();
    $document = Document::factory()->for($project->account)->for($project)->create();
    $page = Livewire::actingAs($project->account->owner)->test(ShowDocument::class, ['documentId' => $document->public_id]);

    $page->call('feature', true)->assertSeeHtml('wire:click="feature(false)"');
    expect($document->fresh()->is_featured)->toBeTrue();

    $page->call('feature', false);
    expect($document->fresh()->is_featured)->toBeFalse();
});

it('refuses a viewer who would feature a document', function () {
    $project = Project::factory()->create();
    $document = Document::factory()->for($project->account)->for($project)->create();
    $viewer = User::factory()->memberOf($project->account, SystemRole::VIEWER)->create();

    Livewire::actingAs($viewer)->test(ShowDocument::class, ['documentId' => $document->public_id])
        ->call('feature', true)->assertForbidden();

    expect($document->fresh()->is_featured)->toBeFalse();
});
