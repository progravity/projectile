<?php

use App\Enums\EpicStatus;
use App\Models\Document;
use App\Models\Epic;
use App\Models\FollowUp;
use App\Models\Project;
use App\Models\Run;
use App\Models\User;
use Illuminate\Support\Facades\Route;

it('loads every page for a signed-in user, in the shell', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    $epic = Epic::factory()->for($project)->withIssues(2)->create(['status' => EpicStatus::InProgress]);
    FollowUp::factory()->for($project)->create();
    $ids = [
        'prefix' => 'CB',
        'identifier' => 'CB-1',
        'epicId' => $epic->public_id,
        'runId' => Run::factory()->for($epic)->create()->public_id,
        'documentId' => Document::factory()->for($project->account)->for($project)->create()->public_id,
    ];
    // Every page that is a Livewire component, so that a new one is covered too.
    $pages = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => in_array('auth', $route->gatherMiddleware(), true) && isset($route->action['livewire_component']))
        ->map(fn ($route) => route($route->getName(), array_intersect_key($ids, array_flip($route->parameterNames()))));

    $this->actingAs($project->account->owner)->withSession(['auth.password_confirmed_at' => time()]);

    expect($pages->count())->toBeGreaterThanOrEqual(18);
    $pages->each(fn (string $page) => $this->get($page)->assertOk()->assertSee('data-toggle="left"', escape: false));
});

it('loads the profile of a user who has no account', function () {
    $this->actingAs(User::factory()->create())->get(route('profile.edit'))->assertOk()->assertDontSee('New project');
});

it('sends the old appearance page to the profile', function () {
    $this->actingAs(owner())->get('/settings/appearance')->assertRedirect('/settings/profile');
});
