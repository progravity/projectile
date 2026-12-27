<?php

use App\Models\Document;
use App\Models\Issue;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('adds one sample project locally, however often it runs', function () {
    $this->app->detectEnvironment(fn () => 'local');

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Project::sole()->name)->toBe('Demo project')
        ->and(Issue::with('status')->get()->pluck('status.kind')->unique()->count())->toBeGreaterThan(2)
        ->and(Document::count())->toBe(1);
    $this->actingAs(User::where('email', 'owner@dev.test')->sole())->get(route('home'))->assertSee('Demo project');
});

it('adds nothing outside local', function () {
    $this->app->detectEnvironment(fn () => 'staging');

    $this->seed(DatabaseSeeder::class);

    expect(Project::count())->toBe(0);
});
