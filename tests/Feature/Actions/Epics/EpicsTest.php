<?php

use App\Actions\Epics\ChangeEpicStatus;
use App\Actions\Epics\CreateEpic;
use App\Actions\Epics\UpdateEpic;
use App\Enums\EpicStatus;
use App\Models\Epic;
use App\Models\Project;
use App\Models\User;
use Illuminate\Validation\ValidationException;

it('adds a planned epic with a slug from its name, its parts, run settings and author', function () {
    $project = Project::factory()->create();
    $author = User::factory()->create();

    $epic = app(CreateEpic::class)->handle($project, $author, [
        'name' => 'Local Demo: Part 2',
        'summary' => 'One line',
        'outcome' => '    code',
        'done_means' => 'Done',
        'not_included' => 'Not this',
        'after_run' => 'Then that',
        'repository' => 'example/app',
        'branch' => 'epic/demo',
        'commit_message_form' => '{issue}: {title}',
        'time_cap_hours' => 3,
    ]);

    expect($epic->fresh())
        ->slug->toBe('local-demo-part-2')
        ->status->toBe(EpicStatus::Planned)
        ->account_id->toBe($project->account_id)
        ->project_id->toBe($project->id)
        ->summary->toBe('One line')
        ->outcome->toBe('    code')
        ->done_means->toBe('Done')
        ->not_included->toBe('Not this')
        ->after_run->toBe('Then that')
        ->repository->toBe('example/app')
        ->branch->toBe('epic/demo')
        ->commit_message_form->toBe('{issue}: {title}')
        ->time_cap_hours->toBe(3)
        ->author->is($author)->toBeTrue();
});

it('rejects invalid input', function (array $input, string $message) {
    $project = Project::factory()->create();

    expect(fn () => app(CreateEpic::class)->handle($project, User::factory()->create(), ['name' => 'Demo', 'summary' => 'One line', ...$input]))
        ->toThrow(ValidationException::class, $message);
    expect(Epic::count())->toBe(0);
})->with([
    'no name' => [['name' => ' '], 'The name field is required.'],
    'a name with nothing for a slug' => [['name' => '!!!'], 'The name needs at least one letter or number.'],
    'no summary' => [['summary' => ''], 'The summary field is required.'],
    'a summary of two lines' => [['summary' => "One\nTwo"], 'The summary must be one line.'],
    'no time at all' => [['time_cap_hours' => 0], 'The time cap hours field must be between 1 and 168.'],
]);

it('keeps slugs unique in a project, not across projects', function () {
    $epic = Epic::factory()->create(['name' => 'Local demo']);
    $create = fn (Project $project) => app(CreateEpic::class)
        ->handle($project, User::factory()->create(), ['name' => 'Local, demo!', 'summary' => 'One line']);

    expect(fn () => $create($epic->project))
        ->toThrow(ValidationException::class, 'Another epic in this project already has the slug local-demo.');
    expect($create(Project::factory()->create())->slug)->toBe('local-demo');
});

it('changes only the given fields', function () {
    $epic = Epic::factory()->create(['name' => 'Local demo', 'outcome' => 'Same', 'branch' => 'main']);

    app(UpdateEpic::class)->handle($epic, ['done_means' => 'New', 'branch' => '']);

    expect($epic->fresh())->slug->toBe('local-demo')->outcome->toBe('Same')->done_means->toBe('New')->branch->toBeNull();
});

it('changes the slug with the name, unless another epic has it', function () {
    $epic = Epic::factory()->create(['name' => 'Local demo']);
    Epic::factory()->for($epic->project)->create(['name' => 'Taken']);
    $update = app(UpdateEpic::class);

    $update->handle($epic, ['name' => 'Local Demo']);
    expect($epic->fresh())->name->toBe('Local Demo')->slug->toBe('local-demo');

    $update->handle($epic, ['name' => 'Remote demo']);
    expect($epic->fresh()->slug)->toBe('remote-demo');

    expect(fn () => $update->handle($epic, ['name' => 'taken']))->toThrow(ValidationException::class);
    expect($epic->fresh()->slug)->toBe('remote-demo');
});

it('moves an epic to any status', function (EpicStatus $status) {
    $epic = Epic::factory()->create();

    app(ChangeEpicStatus::class)->handle($epic, $status);

    expect($epic->fresh()->status)->toBe($status);
})->with(EpicStatus::cases());
