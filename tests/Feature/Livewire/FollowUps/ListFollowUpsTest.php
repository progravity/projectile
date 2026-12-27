<?php

use App\Livewire\FollowUps\ListFollowUps;
use App\Models\FollowUp;
use App\Models\Project;
use App\Models\User;
use JamesGifford\Auth\SystemRole;
use Livewire\Livewire;

it('lists a project\'s open follow-ups, or its closed ones', function () {
    $project = Project::factory()->create();
    FollowUp::factory()->for($project)->create(['text' => 'Ask for <b>keys</b>']);
    FollowUp::factory()->for($project)->closed()->create(['text' => 'Check staging']);
    FollowUp::factory()->for(Project::factory()->for($project->account)->create())->create(['text' => 'Elsewhere']);

    Livewire::actingAs($project->account->owner)->test(ListFollowUps::class, ['prefix' => $project->prefix])
        ->assertSee('Ask for <b>keys</b>')->assertDontSee(['Check staging', 'Elsewhere'])
        ->set('state', 'closed')
        ->assertSee(['Check staging', 'Closed as handled'])->assertDontSee('Ask for');
});

it('adds a follow-up by the signed-in user', function () {
    $project = Project::factory()->create();

    Livewire::actingAs($project->account->owner)->test(ListFollowUps::class, ['prefix' => $project->prefix])
        ->call('add')->assertHasErrors('followUpForm.text')
        ->set('followUpForm.text', 'Ask for keys')->call('add')
        ->assertSet('followUpForm.text', '')->assertSee('Ask for keys');

    expect($project->followUps()->sole()->author->is($project->account->owner))->toBeTrue();
});

it('refuses a follow-up by a viewer, and hides another account\'s', function () {
    $project = Project::factory()->create();
    $viewer = User::factory()->memberOf($project->account, SystemRole::VIEWER)->create();

    Livewire::actingAs($viewer)->test(ListFollowUps::class, ['prefix' => $project->prefix])
        ->set('followUpForm.text', 'Mine')->call('add')->assertForbidden();
    $this->actingAs(owner())->get(route('projects.follow-ups', $project->prefix))->assertNotFound();

    expect(FollowUp::count())->toBe(0);
});
