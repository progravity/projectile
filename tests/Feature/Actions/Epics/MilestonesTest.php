<?php

use App\Actions\Epics\AddMilestone;
use App\Actions\Epics\RemoveMilestone;
use App\Actions\Epics\SetIssueMilestone;
use App\Actions\Epics\UpdateMilestone;
use App\Models\Epic;
use App\Models\Project;
use Illuminate\Validation\ValidationException;

it('adds and renames milestones, each name once per epic', function () {
    [$epic, $other] = Epic::factory()->count(2)->create();
    $first = app(AddMilestone::class)->handle($epic, ['name' => 'First']);
    $second = app(AddMilestone::class)->handle($epic, ['name' => 'Second']);
    app(AddMilestone::class)->handle($other, ['name' => 'First']);

    app(UpdateMilestone::class)->handle($second, ['name' => 'Last']);

    expect($epic->milestones()->pluck('name')->all())->toBe(['First', 'Last'])
        ->and($first->account_id)->toBe($epic->account_id);
    expect(fn () => app(AddMilestone::class)->handle($epic, ['name' => 'First']))
        ->toThrow(ValidationException::class, 'The name has already been taken.');
    expect(fn () => app(UpdateMilestone::class)->handle($second, ['name' => 'First']))
        ->toThrow(ValidationException::class, 'The name has already been taken.');
});

it('gives a milestone a description, and takes it away', function () {
    $epic = Epic::factory()->create();
    $milestone = app(AddMilestone::class)->handle($epic, ['name' => 'First', 'description' => 'Half of it']);
    expect($milestone->fresh()->description)->toBe('Half of it');

    app(UpdateMilestone::class)->handle($milestone, ['description' => '']);

    expect($milestone->fresh())->name->toBe('First')->description->toBeNull()
        ->and($epic->history()->value('what'))->toBe('changed the description of the milestone “First”');
});

it('puts an issue in a milestone and takes it out', function () {
    $epic = Epic::factory()->for(Project::factory()->create(['prefix' => 'CB']))->withIssues(1)->create();
    $milestone = app(AddMilestone::class)->handle($epic, ['name' => 'First']);
    $set = app(SetIssueMilestone::class);

    $set->handle($epic, 'CB-1', $milestone->public_id);
    expect($epic->epicIssues()->sole()->milestone_id)->toBe($milestone->id);

    $set->handle($epic, 'CB-1', null);
    expect($epic->epicIssues()->sole()->milestone_id)->toBeNull();
});

it('rejects a milestone of another epic', function () {
    $epic = Epic::factory()->for(Project::factory()->create(['prefix' => 'CB']))->withIssues(1)->create();
    $milestone = app(AddMilestone::class)->handle(Epic::factory()->for($epic->project)->create(), ['name' => 'First']);

    expect(fn () => app(SetIssueMilestone::class)->handle($epic, 'CB-1', $milestone->public_id))
        ->toThrow(ValidationException::class, "Choose one of the epic's milestones.");
});

it('keeps the issues of a removed milestone in the epic', function () {
    $epic = Epic::factory()->for(Project::factory()->create(['prefix' => 'CB']))->withIssues(1)->create();
    $milestone = app(AddMilestone::class)->handle($epic, ['name' => 'First']);
    app(SetIssueMilestone::class)->handle($epic, 'CB-1', $milestone->public_id);

    app(RemoveMilestone::class)->handle($milestone);

    expect($epic->milestones()->count())->toBe(0)
        ->and($epic->epicIssues()->sole())->position->toBe(1)->milestone_id->toBeNull();
});
