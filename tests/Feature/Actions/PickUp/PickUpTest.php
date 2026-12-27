<?php

use App\Actions\PickUp\TickPickUpStep;
use App\Actions\PickUp\WritePickUp;
use App\Actions\Runs\EndRun;
use App\Enums\RunResult;
use App\Models\Integration;
use App\Models\PickUpStep;
use App\Models\Project;
use App\Models\Run;
use Illuminate\Validation\ValidationException;

it('replaces the whole list, in order, and notes who wrote it and when', function () {
    $this->freezeSecond();
    $project = Project::factory()->create();
    $owner = $project->account->owner;
    $integration = Integration::factory()->for($project->account)->create();
    app(WritePickUp::class)->handle($project, $owner, ['steps' => [['text' => 'Old', 'is_done' => true]]]);
    $this->travel(5)->minutes();

    app(WritePickUp::class)->handle($project, $integration, ['steps' => [
        ['text' => ' Pull ', 'command' => " git pull\n"], ['text' => 'Look', 'command' => ' '],
    ]]);

    expect($project->pickUpSteps()->get()->map->only(['position', 'text', 'command', 'is_done'])->all())->toBe([
        ['position' => 1, 'text' => 'Pull', 'command' => 'git pull', 'is_done' => false],
        ['position' => 2, 'text' => 'Look', 'command' => null, 'is_done' => false],
    ])
        ->and($project->pickUpList()->sole())->author->is($integration)->toBeTrue()->written_at->equalTo(now())->toBeTrue()
        ->and($project->history()->first()->what)->toBe('wrote Pick up here');
});

it('keeps the old list when a new one is refused', function (array $steps, string $message) {
    $project = Project::factory()->create();
    app(WritePickUp::class)->handle($project, $project->account->owner, ['steps' => [['text' => 'Old']]]);

    expect(fn () => app(WritePickUp::class)->handle($project, $project->account->owner, ['steps' => $steps]))
        ->toThrow(ValidationException::class, $message)
        ->and($project->pickUpSteps()->pluck('text')->all())->toBe(['Old']);
})->with([
    'a step that says nothing' => [[['text' => 'One'], ['text' => ' ']], 'Say what to do in step 2.'],
    'too many steps' => [array_fill(0, 21, ['text' => 'One']), 'must not have more than 20 items'],
]);

it('ticks a step off and back on, and leaves who wrote the list', function () {
    $project = Project::factory()->create();
    $integration = Integration::factory()->for($project->account)->create();
    app(WritePickUp::class)->handle($project, $integration, ['steps' => [['text' => 'Pull']]]);
    $this->actingAs($project->account->owner);

    app(TickPickUpStep::class)->handle(PickUpStep::sole(), true);
    expect(PickUpStep::sole()->is_done)->toBeTrue();
    app(TickPickUpStep::class)->handle(PickUpStep::sole(), false);

    expect(PickUpStep::sole()->is_done)->toBeFalse()
        ->and($project->pickUpList()->sole()->author->is($integration))->toBeTrue()
        ->and($project->history()->limit(2)->pluck('what')->all())->toBe(['unticked “Pull”', 'ticked off “Pull”']);
});

it('lets a run a person started end without it', function () {
    $run = Run::factory()->create();

    app(EndRun::class)->handle($run, RunResult::Finished);

    expect($run->fresh()->result)->toBe(RunResult::Finished);
});
