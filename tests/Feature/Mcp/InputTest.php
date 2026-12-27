<?php

use App\Mcp\Tools\ListProjectsTool;
use App\Mcp\Tools\UpdateIssueTool;
use App\Mcp\Tools\UpdateProjectTool;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\Project;

it('refuses arguments that do not fit the tool', function (string $tool, array $arguments, string $message) {
    $project = Project::factory()->create(['prefix' => 'CB']);
    Issue::factory()->for($project)->create(['title' => 'Old']);

    callTool(Integration::factory()->for($project->account)->create(), $tool, $arguments)->assertHasErrors([$message]);

    expect(Issue::sole()->title)->toBe('Old');
})->with([
    'misspelled' => [UpdateIssueTool::class, ['issue' => 'CB-1', 'title' => 'New', 'state' => 'done'], 'Unknown argument: state. This tool takes: issue, title,'],
    'for a tool that takes none' => [ListProjectsTool::class, ['page' => 2], 'Unknown argument: page. This tool takes: nothing.'],
    'missing' => [UpdateIssueTool::class, ['title' => 'New'], 'Missing argument: issue.'],
    'of another type' => [UpdateIssueTool::class, ['issue' => 'CB-1', 'title' => 'New', 'ready' => 'yes'], 'ready must be of type boolean.'],
    'a list of another type' => [UpdateIssueTool::class, ['issue' => 'CB-1', 'title' => 'New', 'needs' => [1]], 'Each item in needs must be of type string.'],
    'an object without its name' => [UpdateProjectTool::class, ['project' => 'CB', 'rename_domains' => [['id' => 'domain_x']]], 'Missing argument: name.'],
]);

it('takes null as left out, unless null has a meaning', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    $issue = Issue::factory()->for($project)->create(['title' => 'Old', 'description' => 'Old']);

    callTool(Integration::factory()->for($project->account)->create(), UpdateIssueTool::class, [
        'issue' => 'CB-1', 'title' => null, 'description' => null,
    ])->assertOk();

    expect($issue->fresh())->title->toBe('Old')->description->toBeNull();
});
