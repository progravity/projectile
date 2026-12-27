<?php

use App\Models\Issue;
use App\Models\Project;

it('refuses to delete an issue', function () {
    $issue = Issue::factory()->create();

    expect(fn () => $issue->delete())->toThrow(LogicException::class);
    $this->assertModelExists($issue);
});

it('is found by its identifier', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    Issue::factory()->for($project)->create();
    $issue = Issue::factory()->for($project)->create();

    expect($issue->identifier())->toBe('CB-2')
        ->and($project->account->issues()->identifiedBy('cb-2')->sole()->is($issue))->toBeTrue();
});

it('is not found by anything else', function (string $identifier) {
    $project = Project::factory()->create(['prefix' => 'CB']);
    Issue::factory()->for($project)->create();

    expect($project->account->issues()->identifiedBy($identifier)->exists())->toBeFalse();
})->with(['another number' => 'CB-2', 'another prefix' => 'CD-1', 'a leading zero' => 'CB-01', 'no number' => 'CB', 'empty' => '', 'trailing text' => 'CB-1x']);
