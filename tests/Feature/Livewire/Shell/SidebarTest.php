<?php

use App\Enums\EpicStatus;
use App\Livewire\Projects\ShowProject;
use App\Livewire\Shell\Sidebar;
use App\Models\Epic;
use App\Models\FollowUp;
use App\Models\Project;
use Livewire\Livewire;

it('lists the account\'s projects by name, and only opens the current one', function () {
    $project = Project::factory()->create(['name' => 'Zebra', 'prefix' => 'ZB']);
    Project::factory()->for($project->account)->create(['name' => 'Apple', 'prefix' => 'AP']);
    Project::factory()->create(['name' => 'Theirs']);

    Livewire::actingAs($project->account->owner)->test(Sidebar::class, ['project' => $project, 'section' => 'home'])
        ->assertSeeInOrder(['Apple', 'Zebra', 'Home', 'Issues', 'Epics', 'Runs', 'Follow-ups', 'Documents'])
        ->assertSee(route('projects.runs', 'ZB'))
        ->assertDontSee([route('projects.runs', 'AP'), 'Theirs']);
});

it('lists the epics in progress and then the planned ones, five at most', function () {
    $project = Project::factory()->create();
    foreach (['Done with' => EpicStatus::Completed, 'Planned one' => EpicStatus::Planned, 'Working on' => EpicStatus::InProgress] as $name => $status) {
        Epic::factory()->for($project)->create(['name' => $name, 'status' => $status]);
    }
    $sidebar = Livewire::actingAs($project->account->owner)->test(Sidebar::class, ['project' => $project]);
    $sidebar->assertSeeInOrder(['Working on', 'Planned one', '1 more'])->assertDontSee('Done with');

    Epic::factory()->count(4)->for($project)->create(['status' => EpicStatus::Planned]);

    $sidebar->call('refresh')->assertSee('2 more');
});

it('shows the open follow-ups, and counts them again after a change', function () {
    $project = Project::factory()->create();
    [$followUp] = FollowUp::factory()->count(2)->for($project)->create();
    FollowUp::factory()->for($project)->closed()->create();
    $sidebar = Livewire::actingAs($project->account->owner)->test(Sidebar::class, ['project' => $project])
        ->assertViewHas('openFollowUps', 2);

    Livewire::test(ShowProject::class, ['prefix' => $project->prefix])
        ->call('closeFollowUp', $followUp->public_id)
        ->assertDispatchedTo(Sidebar::class, 'account-changed');

    $sidebar->dispatch('account-changed')->assertViewHas('openFollowUps', 1);
});

it('has a button to minimize the current project, and no other', function () {
    $project = Project::factory()->create(['name' => 'Zebra', 'prefix' => 'ZB']);
    Project::factory()->for($project->account)->create(['name' => 'Apple', 'prefix' => 'AP']);
    $this->actingAs($project->account->owner);

    $this->get('/projects/ZB/issues')
        ->assertSee(['data-project="ZB"', 'data-fold="ZB"', 'aria-label="Minimize Zebra"', 'data-open-project="AP"'], escape: false)
        ->assertDontSee(['data-fold="AP"', 'data-open-project="ZB"'], escape: false);
    $this->get('/')->assertDontSee(['data-project=', 'data-fold='], escape: false);
});
