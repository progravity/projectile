<?php

use App\Enums\EpicHealth;
use App\Enums\RunOutcome;
use App\Enums\RunResult;
use App\Models\Epic;
use App\Models\EpicIssue;
use Database\Seeders\DatabaseSeeder;

it('adds one sample epic locally with a run order and a finished run, however often it runs', function () {
    $this->app->detectEnvironment(fn () => 'local');

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $epic = Epic::sole();
    $run = $epic->runs()->sole();

    expect($epic->runOrder)->toHaveCount(6)
        ->and($epic->leftOut)->toHaveCount(1)
        ->and($epic->nextIssue())->not->toBeNull()
        ->and($epic->standing()->filter(fn (EpicIssue $row) => $row->isWaiting()))->toHaveCount(1)
        ->and($epic->health())->toBe(EpicHealth::AtRisk)
        ->and($run->result)->toBe(RunResult::Finished)
        ->and($run->entries->pluck('outcome')->all())->toBe(RunOutcome::cases());
});

it('adds nothing outside local', function () {
    $this->app->detectEnvironment(fn () => 'staging');

    $this->seed(DatabaseSeeder::class);

    expect(Epic::count())->toBe(0);
});
