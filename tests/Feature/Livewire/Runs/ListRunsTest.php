<?php

use App\Models\Epic;
use App\Models\Project;
use App\Models\Run;

it('lists the project\'s runs, newest first', function () {
    $project = Project::factory()->create();
    foreach (['Booking', 'Payments'] as $name) {
        Run::factory()->for(Epic::factory()->for($project)->create(['name' => $name]))->create(['model' => 'Opus 5.6']);
    }
    Run::factory()->for(Epic::factory()->for(Project::factory()->for($project->account))->create(['name' => 'Elsewhere']))->create();

    $this->actingAs($project->account->owner)->get(route('projects.runs', $project->prefix))
        ->assertSeeInOrder(['Run on Payments', '(Opus 5.6)', 'Running', '0 issues worked', 'Run on Booking'])
        ->assertDontSee('Elsewhere');
});

it('lists the runs of one epic of the project', function () {
    $project = Project::factory()->create();
    [$epic, $other] = Epic::factory()->count(2)->for($project)->create();
    $runs = collect([$epic, $other])->map(fn (Epic $of) => Run::factory()->for($of)->create());
    $owner = $this->actingAs($project->account->owner);

    $owner->get(route('projects.runs', ['prefix' => $project->prefix, 'epic' => $epic->public_id]))
        ->assertSee(["Runs of {$epic->name}", route('runs.show', $runs[0])])->assertDontSee(route('runs.show', $runs[1]));
    $owner->get(route('projects.runs', ['prefix' => $project->prefix, 'epic' => Epic::factory()->create()->public_id]))->assertNotFound();
});
