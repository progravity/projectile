<?php

use App\Mcp\Tools\AddFollowUpTool;
use App\Mcp\Tools\CloseFollowUpTool;
use App\Mcp\Tools\GetIssueTool;
use App\Mcp\Tools\ListFollowUpsTool;
use App\Models\FollowUp;
use App\Models\Integration;
use App\Models\Project;

beforeEach(function () {
    $this->integration = Integration::factory()->create(['name' => 'My Claude']);
    $this->project = Project::factory()->for($this->integration->account)->create(['prefix' => 'CB']);
});

it('adds a follow-up and lists it', function () {
    callTool($this->integration, AddFollowUpTool::class, ['project' => 'CB', 'text' => 'Ask for keys'])
        ->assertOk()->assertSee('Added the follow-up follow_');

    expect(readTool($this->integration, ListFollowUpsTool::class))->toBe([
        'follow_ups' => [[
            'id' => FollowUp::sole()->public_id, 'text' => 'Ask for keys', 'author' => 'My Claude', 'project' => 'CB', 'open' => true,
        ]],
        'total' => 1,
    ]);
});

it('lists open follow-ups unless asked for others', function () {
    FollowUp::factory()->for($this->project)->create(['text' => 'Open']);
    FollowUp::factory()->for($this->project)->closed()->create(['text' => 'Closed']);
    FollowUp::factory()->for(Project::factory()->for($this->project->account)->create(['prefix' => 'XX']))->create(['text' => 'Elsewhere']);
    $list = fn (array $arguments) => array_column(readTool($this->integration, ListFollowUpsTool::class, $arguments)['follow_ups'] ?? [], 'text');

    expect($list([]))->toBe(['Elsewhere', 'Open'])
        ->and($list(['project' => 'CB']))->toBe(['Open'])
        ->and($list(['project' => 'CB', 'state' => 'closed']))->toBe(['Closed'])
        ->and($list(['project' => 'CB', 'state' => 'all']))->toBe(['Closed', 'Open']);
});

it('closes a follow-up as handled', function () {
    $followUp = FollowUp::factory()->for($this->project)->create();

    callTool($this->integration, CloseFollowUpTool::class, ['follow_up' => $followUp->public_id, 'as' => 'handled'])
        ->assertOk()->assertSee("Closed {$followUp->public_id} as handled.");
    expect($followUp->fresh()->isOpen())->toBeFalse();

    callTool($this->integration, CloseFollowUpTool::class, ['follow_up' => $followUp->public_id, 'as' => 'handled'])
        ->assertHasErrors(['That follow-up is already closed.']);
});

it('closes a follow-up by turning it into an issue', function () {
    $followUp = FollowUp::factory()->for($this->project)->create(['text' => 'Ask for keys']);

    callTool($this->integration, CloseFollowUpTool::class, ['follow_up' => $followUp->public_id, 'as' => 'issue', 'title' => 'Get test keys'])
        ->assertOk()->assertSee('It is now CB-1: Get test keys.');

    expect(readTool($this->integration, ListFollowUpsTool::class, ['state' => 'closed'])['follow_ups'][0]['became'])->toBe('CB-1')
        ->and(readTool($this->integration, GetIssueTool::class, ['issue' => 'CB-1']))
        ->toMatchArray(['description' => 'Ask for keys', 'from_follow_up' => $followUp->public_id]);
});

it('refuses a title for a follow-up that becomes no issue, and one there is not', function () {
    $followUp = FollowUp::factory()->for($this->project)->create();

    callTool($this->integration, CloseFollowUpTool::class, ['follow_up' => $followUp->public_id, 'as' => 'handled', 'title' => 'New'])
        ->assertHasErrors(['handled takes no title or description.']);
    callTool($this->integration, CloseFollowUpTool::class, ['follow_up' => 'follow_x', 'as' => 'handled'])
        ->assertHasErrors(['There is no follow-up follow_x. list_follow_ups shows their IDs.']);

    expect($followUp->fresh()->isOpen())->toBeTrue();
});
