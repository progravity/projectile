<?php

use App\Models\Issue;
use App\Models\Project;

it('opens a project’s pages by its prefix or its public ID', function (string $route) {
    $project = Project::factory()->create(['name' => 'Bearings', 'prefix' => 'CB']);
    $this->actingAs($project->account->owner);

    foreach (['CB', 'cb', $project->public_id] as $address) {
        $this->get(route($route, $address))->assertOk()->assertSee('Bearings');
    }
})->with(['projects.show', 'projects.edit', 'projects.issues', 'projects.follow-ups']);

it('opens an issue by its identifier or its public ID', function () {
    $issue = Issue::factory()->for(Project::factory()->create(['prefix' => 'CB']))->create(['title' => 'Fix it']);
    $this->actingAs($issue->account->owner);

    foreach (['CB-1', 'cb-1', $issue->public_id] as $address) {
        $this->get(route('issues.show', $address))->assertOk()->assertSee('CB-1 Fix it');
    }
});

it('links with the prefix and the identifier, whichever form opened the page', function () {
    $issue = Issue::factory()->for(Project::factory()->create(['prefix' => 'CB']))->create();
    $this->actingAs($issue->account->owner);

    $this->get(route('projects.issues', $issue->project->public_id))
        ->assertSee([route('projects.show', 'CB'), route('issues.show', 'CB-1')])
        ->assertDontSee(route('projects.show', $issue->project->public_id).'"', false);
});

it('returns 404 for the public ID of another account’s project or issue', function () {
    $issue = Issue::factory()->create();
    $this->actingAs(owner());

    $this->get(route('projects.show', $issue->project->public_id))->assertNotFound();
    $this->get(route('issues.show', $issue->public_id))->assertNotFound();
});
