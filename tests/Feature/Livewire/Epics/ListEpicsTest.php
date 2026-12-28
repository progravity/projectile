<?php

use App\Actions\Runs\EndRun;
use App\Enums\EpicStatus;
use App\Enums\RunResult;
use App\Enums\StatusKind;
use App\Livewire\Epics\ListEpics;
use App\Models\Epic;
use App\Models\Project;
use App\Models\Run;
use App\Models\User;
use JamesGifford\Auth\SystemRole;
use Livewire\Livewire;

it('lists the project\'s epics with their status, health and progress', function () {
    $project = Project::factory()->create();
    $epic = Epic::factory()->for($project)->withIssues(3)->create(['name' => 'Local demo', 'status' => EpicStatus::Completed]);
    $project->issues()->first()->status()->associate($project->account->statuses()->where('kind', StatusKind::Done)->sole())->save();
    app(EndRun::class)->handle(Run::factory()->for($epic)->create(), RunResult::Stopped);
    Epic::factory()->for($project)->withIssues(2)->create(['name' => 'Second epic']);
    Epic::factory()->for(Project::factory()->for($project->account))->create(['name' => 'Elsewhere']);

    $this->actingAs($project->account->owner)->get(route('projects.epics', $project->prefix))
        ->assertSeeInOrder(['Second epic', '0 of 2 finished', 'Planned', 'No runs yet', 'Local demo', '1 of 3 finished', 'Completed', 'Off track'])
        ->assertDontSee('Elsewhere');
});

it('creates an epic by the signed-in user and opens it', function () {
    $project = Project::factory()->create();

    $page = Livewire::actingAs($project->account->owner)->test(ListEpics::class, ['prefix' => $project->prefix])
        ->set('epicForm', ['name' => 'Local demo', 'summary' => ''])
        ->call('createEpic')
        ->assertHasErrors('epicForm.summary')
        ->set('epicForm.summary', 'One line')
        ->call('createEpic');

    $epic = Epic::sole();
    $page->assertRedirect(route('epics.show', $epic));
    expect($epic)->project_id->toBe($project->id)->author->is($project->account->owner)->toBeTrue();
});

it('refuses a new epic by a viewer', function () {
    $project = Project::factory()->create();
    $viewer = User::factory()->memberOf($project->account, SystemRole::VIEWER)->create();

    Livewire::actingAs($viewer)->test(ListEpics::class, ['prefix' => $project->prefix])
        ->assertDontSee('Add an epic')
        ->set('epicForm', ['name' => 'Local demo', 'summary' => 'One line'])
        ->call('createEpic')
        ->assertForbidden();

    expect(Epic::count())->toBe(0);
});
