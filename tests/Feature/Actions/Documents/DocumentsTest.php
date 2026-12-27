<?php

use App\Actions\Documents\CreateDocument;
use App\Actions\Documents\UpdateDocument;
use App\Models\Document;
use App\Models\Project;
use App\Models\User;
use Illuminate\Validation\ValidationException;

it('adds a document to a project', function () {
    $user = User::factory()->withAccount()->create();
    $project = Project::factory()->for($user->ownedAccounts()->sole())->create();

    $document = app(CreateDocument::class)->handle($project, $user, ['title' => 'Decisions', 'body' => '# One']);

    expect($document->fresh())
        ->title->toBe('Decisions')
        ->body->toBe('# One')
        ->project_id->toBe($project->id)
        ->account_id->toBe($project->account_id)
        ->author->is($user)->toBeTrue();
});

it('adds a document to the whole account', function () {
    $user = User::factory()->withAccount()->create();
    $account = $user->ownedAccounts()->sole();

    $document = app(CreateDocument::class)->handle($account, $user, ['title' => 'Decisions']);

    expect($document->fresh())->project_id->toBeNull()->account_id->toBe($account->id);
});

it('changes only the given fields', function () {
    $document = Document::factory()->create(['title' => 'Old', 'body' => 'Text']);

    app(UpdateDocument::class)->handle($document, ['title' => 'New']);

    expect($document->fresh())->title->toBe('New')->body->toBe('Text');
});

it('requires a title', function () {
    $user = User::factory()->withAccount()->create();

    expect(fn () => app(CreateDocument::class)->handle($user->ownedAccounts()->sole(), $user, ['title' => '']))
        ->toThrow(ValidationException::class, 'The title field is required.');
});
