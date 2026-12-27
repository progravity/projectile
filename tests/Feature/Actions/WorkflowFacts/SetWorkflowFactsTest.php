<?php

use App\Actions\WorkflowFacts\SetWorkflowFacts;
use App\Mcp\Tools\GetProjectTool;
use App\Mcp\Tools\UpdateProjectTool;
use App\Models\Integration;
use App\Models\Project;
use Illuminate\Validation\ValidationException;

it('gives a project the account\'s facts, save those of its own', function () {
    $project = Project::factory()->create();
    $set = app(SetWorkflowFacts::class);
    $set->handle($project->account, ['notes' => 'Shared', 'main_branch' => 'main', 'skills' => 'one, two']);
    $set->handle($project, ['main_branch' => 'trunk']);

    expect($project->fresh()->workflowFacts())->toBe(['main_branch' => 'trunk', 'skills' => 'one, two', 'notes' => 'Shared'])
        ->and($project->history()->first()->what)->toBe('changed the workflow facts: main branch')
        ->and($project->account->fresh()->workflow_facts)->toMatchArray(['main_branch' => 'main']);

    $set->handle($project, ['main_branch' => ' ']);
    expect($project->fresh()->workflowFacts()['main_branch'])->toBe('main');
});

it('changes only the facts it is given, and records nothing when none change', function () {
    $project = Project::factory()->create();
    $set = app(SetWorkflowFacts::class);
    $set->handle($project, ['notes' => 'Kept', 'skills' => 'one']);
    $set->handle($project, ['skills' => 'two']);
    $changes = $project->history()->count();

    $set->handle($project, ['skills' => 'two', 'repository' => '']);

    expect($project->fresh()->workflow_facts)->toEqual(['notes' => 'Kept', 'skills' => 'two'])
        ->and($project->history()->count())->toBe($changes);
});

it('refuses a one-line fact of two lines', function () {
    $project = Project::factory()->create();

    app(SetWorkflowFacts::class)->handle($project, ['repository' => "one\ntwo"]);
})->throws(ValidationException::class, 'The repository must be one line.');

it('is set for a project and read through the tools', function () {
    $integration = Integration::factory()->create();
    $project = Project::factory()->for($integration->account)->create(['prefix' => 'CB']);
    app(SetWorkflowFacts::class)->handle($project->account, ['main_branch' => 'main', 'final_checks' => 'composer test']);

    callTool($integration, UpdateProjectTool::class, ['project' => 'CB', 'workflow' => ['main_branch' => 'trunk', 'protected_paths' => 'docs/plan.md']])
        ->assertOk()->assertSee('CB: changed the workflow facts: main branch, paths that must never be edited.');
    expect(readTool($integration, GetProjectTool::class, ['project' => 'CB'])['workflow'])
        ->toBe(['main_branch' => 'trunk', 'final_checks' => 'composer test', 'protected_paths' => 'docs/plan.md']);

    callTool($integration, UpdateProjectTool::class, ['project' => 'CB', 'workflow' => ['main_branch' => null]])->assertOk();
    expect(readTool($integration, GetProjectTool::class, ['project' => 'CB'])['workflow']['main_branch'])->toBe('main');

    callTool($integration, UpdateProjectTool::class, ['project' => 'CB', 'workflow' => ['branch' => 'main']])
        ->assertHasErrors(['Unknown argument: branch.']);
});
