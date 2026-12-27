<?php

use App\Actions\Issues\CreateIssue;
use App\Contracts\Author;
use App\Enums\StatusKind;
use App\Models\Issue;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Validation\ValidationException;

it('files an issue in the backlog, not ready, with its author', function () {
    $user = User::factory()->withAccount()->create();
    $project = Project::factory()->for($user->ownedAccounts()->sole())->create(['prefix' => 'CB']);

    $issue = app(CreateIssue::class)->handle($project, $user, ['title' => 'Fix it', 'description' => 'How']);

    expect($issue->fresh())
        ->identifier()->toBe('CB-1')
        ->title->toBe('Fix it')
        ->description->toBe('How')
        ->account_id->toBe($project->account_id)
        ->is_ready->toBeFalse()
        ->status->kind->toBe(StatusKind::Backlog)
        ->author->is($user)->toBeTrue();
});

it('numbers issues within their own project', function () {
    $user = User::factory()->withAccount()->create();
    [$first, $second] = Project::factory()->count(2)->for($user->ownedAccounts()->sole())->create();
    $create = app(CreateIssue::class);

    $numbers = collect([$first, $first, $second, $first])
        ->map(fn (Project $project) => $create->handle($project, $user, ['title' => 'An issue'])->number);

    expect($numbers->all())->toBe([1, 2, 1, 3]);
});

it('requires a title', function () {
    $project = Project::factory()->create();

    expect(fn () => app(CreateIssue::class)->handle($project, User::factory()->create(), ['title' => '']))
        ->toThrow(ValidationException::class, 'The title field is required.');
    expect(Issue::count())->toBe(0);
});

it('accepts an author that is not a user', function () {
    $robot = new class extends Model implements Author
    {
        protected $table = 'projects';

        public function authorName(): string
        {
            return 'My Claude';
        }
    };
    Relation::morphMap(['robot' => $robot::class]);
    $project = Project::factory()->create();
    $author = $robot->newQuery()->findOrFail($project->id);

    $issue = app(CreateIssue::class)->handle($project, $author, ['title' => 'Found by a robot']);

    expect($issue->fresh()->author)->toBeInstanceOf($robot::class)->authorName()->toBe('My Claude');
});
