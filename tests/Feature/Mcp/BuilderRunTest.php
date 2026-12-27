<?php

use App\Enums\EpicStatus;
use App\Enums\RunResult;
use App\Mcp\Tools;
use App\Models\Epic;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Run;

it('walks an epic run as a Builder, which cannot end until Pick up here is written', function () {
    $builder = Integration::factory()->builder()->create(['name' => 'Claude Code']);
    $project = Project::factory()->for($builder->account)->create(['prefix' => 'CB']);
    $epic = Epic::factory()->for($project)->withIssues(2)->create(['name' => 'Booking']);
    $call = fn (string $tool, array $arguments) => callTool($builder, $tool, $arguments)->assertOk();

    expect(readTool($builder, Tools\GetEpicTool::class, ['epic' => 'CB/booking'])['next'])->toBe('CB-1');
    // One written before the run does not count for it.
    $call(Tools\WritePickUpHereTool::class, ['project' => 'CB', 'steps' => [['text' => 'Before the run']]]);
    $call(Tools\StartRunTool::class, ['on' => 'CB/booking', 'model' => 'Fable 5.2'])->assertSee('as Fable 5.2');
    $run = readTool($builder, Tools\GetEpicTool::class, ['epic' => 'CB/booking'])['latest_run'];

    while (($next = $epic->fresh()->nextIssue()?->identifier()) !== null) {
        expect(readTool($builder, Tools\GetNextIssueTool::class, ['epic' => 'CB/booking'])['issue'])->toBe($next);
        $call(Tools\StartEntryTool::class, ['run' => $run, 'issue' => $next]);
        $call(Tools\AddAgentNoteTool::class, ['issue' => $next, 'note' => 'Seen']);
        $call(Tools\EndEntryTool::class, ['run' => $run, 'issue' => $next, 'outcome' => 'needs_review', 'question' => "Is {$next} right?", 'checks_passed' => true]);
    }

    $call(Tools\CreateIssueTool::class, ['project' => 'CB', 'title' => 'The page is slow']);
    $call(Tools\AddFollowUpTool::class, ['project' => 'CB', 'text' => 'Ask for keys', 'run' => $run, 'issue' => 'CB-2']);
    $call(Tools\UpdateRunTool::class, ['run' => $run, 'summary' => 'Two issues']);

    callTool($builder, Tools\EndRunTool::class, ['run' => $run, 'result' => 'finished'])
        ->assertHasErrors(['Write Pick up here for CB before ending this run.']);
    expect(Run::sole()->result)->toBe(RunResult::Running);

    $call(Tools\WritePickUpHereTool::class, ['project' => 'CB', 'steps' => [['text' => 'Answer the questions'], ['text' => 'Pull', 'command' => 'git pull']]]);
    $call(Tools\EndRunTool::class, ['run' => $run, 'result' => 'finished']);

    expect(Run::sole()->result)->toBe(RunResult::Finished)
        ->and($epic->fresh()->status)->toBe(EpicStatus::InProgress)
        ->and(readTool($builder, Tools\GetProjectTool::class, ['project' => 'CB'])['pick_up_here'])->toMatchArray([
            'author' => 'Claude Code · Fable 5.2',
            'steps' => [['text' => 'Answer the questions', 'done' => false], ['text' => 'Pull', 'command' => 'git pull', 'done' => false]],
        ]);
    $waiting = readTool($builder, Tools\GetWaitingOnYouTool::class, ['project' => 'CB']);
    expect(array_column($waiting['in_review'], 'question'))->toBe(['Is CB-1 right?', 'Is CB-2 right?'])
        ->and($waiting['follow_ups'][0])->toMatchArray(['text' => 'Ask for keys', 'run' => $run, 'issue' => 'CB-2', 'author' => 'Claude Code · Fable 5.2'])
        ->and(array_column($waiting['found'], 'issue'))->toBe(['CB-3']);
});

it('counts only what the run\'s own integration wrote, for the run\'s own project', function () {
    $builder = Integration::factory()->builder()->create(['model' => 'Fable 5.2']);
    $other = Integration::factory()->for($builder->account)->create();
    $project = Project::factory()->for($builder->account)->create(['prefix' => 'CB']);
    Project::factory()->for($builder->account)->create(['prefix' => 'XX']);
    Issue::factory()->for($project)->ready()->create();
    callTool($builder, Tools\StartRunTool::class, ['on' => 'CB-1'])->assertOk();
    $write = fn (Integration $by, string $prefix) => callTool($by, Tools\WritePickUpHereTool::class, ['project' => $prefix, 'steps' => [['text' => 'Go on']]])->assertOk();
    $end = fn () => callTool($builder, Tools\EndRunTool::class, ['run' => Run::sole()->public_id, 'result' => 'finished']);

    $write($other, 'CB');
    $write($builder, 'XX');
    $end()->assertHasErrors(['Write Pick up here for CB']);

    $write($builder, 'CB');
    $write($other, 'CB');
    $end()->assertOk();
});
