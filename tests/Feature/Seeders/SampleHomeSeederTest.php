<?php

use App\Models\PickUpList;
use App\Models\Project;
use App\Support\WaitingOnYou;
use Database\Seeders\DatabaseSeeder;

it('fills every part of the sample project\'s home page, however often it runs', function () {
    $this->app->detectEnvironment(fn () => 'local');

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $project = Project::sole();
    $waiting = WaitingOnYou::in($project);
    expect($project->pickUpSteps()->count())->toBe(4)
        ->and($project->nextStep)->not->toBeNull()
        ->and($project->documents()->where('is_featured', true)->count())->toBe(1)
        ->and($project->nextUp())->not->toBeEmpty()
        ->and($waiting->inReview->first()->latestRunEntry->question)->not->toBeNull()
        ->and($waiting->followUps)->toHaveCount(2)
        ->and($waiting->manual)->toHaveCount(1)
        ->and($waiting->found)->not->toBeEmpty()
        ->and($project->epics()->sole()->health())->not->toBeNull()
        ->and($project->workflowFacts())->toMatchArray(['quick_checks' => 'npm test', 'final_checks' => 'composer test']);
});

it('adds nothing outside local', function () {
    $this->app->detectEnvironment(fn () => 'staging');

    $this->seed(DatabaseSeeder::class);

    expect(PickUpList::count())->toBe(0);
});
