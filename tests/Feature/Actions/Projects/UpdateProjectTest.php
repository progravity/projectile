<?php

use App\Actions\Projects\UpdateProject;
use App\Models\Issue;
use App\Models\Project;
use Illuminate\Validation\ValidationException;

it('changes only the given fields', function () {
    $project = Project::factory()->create(['name' => 'Old', 'prefix' => 'AB']);

    app(UpdateProject::class)->handle($project, ['description' => 'New text']);

    expect($project->fresh())->name->toBe('Old')->prefix->toBe('AB')->description->toBe('New text');
});

it('changes the prefix of a project with no issues', function () {
    $project = Project::factory()->create(['prefix' => 'AB']);

    app(UpdateProject::class)->handle($project, ['prefix' => 'CD']);

    expect($project->fresh()->prefix)->toBe('CD');
});

it('refuses to change the prefix once the project has issues', function () {
    $project = Project::factory()->create(['name' => 'Old', 'prefix' => 'AB']);
    Issue::factory()->for($project)->create();

    expect(fn () => app(UpdateProject::class)->handle($project, ['name' => 'New', 'prefix' => 'CD']))
        ->toThrow(ValidationException::class, 'The prefix cannot change once the project has issues.');
    expect($project->fresh())->name->toBe('Old')->prefix->toBe('AB');
});

it('still changes the name of a project with issues when the prefix is the same', function () {
    $project = Project::factory()->create(['prefix' => 'AB']);
    Issue::factory()->for($project)->create();

    app(UpdateProject::class)->handle($project, ['name' => 'New', 'prefix' => 'AB']);

    expect($project->fresh()->name)->toBe('New');
});

it('rejects a prefix another project in the account uses', function () {
    $project = Project::factory()->create(['prefix' => 'AB']);
    Project::factory()->for($project->account)->create(['prefix' => 'CD']);

    expect(fn () => app(UpdateProject::class)->handle($project, ['prefix' => 'CD']))
        ->toThrow(ValidationException::class, 'Another project already uses this prefix.');
});
