<?php

use App\Actions\PickUp\WritePickUp;
use App\Actions\Runs\EndRun;
use App\Actions\Runs\RecordRunOutcome;
use App\Actions\Runs\StartRunEntry;
use App\Enums\EpicStatus;
use App\Enums\RunOutcome;
use App\Enums\RunResult;
use App\Enums\StatusKind;
use App\Livewire\Projects\ShowProject;
use App\Models\Document;
use App\Models\Domain;
use App\Models\Epic;
use App\Models\FollowUp;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\PickUpStep;
use App\Models\Project;
use App\Models\Run;
use App\Models\User;
use JamesGifford\Auth\SystemRole;
use Livewire\Livewire;

it('shows the project at its prefix', function () {
    $project = Project::factory()->create(['name' => 'CodeBearing', 'prefix' => 'CB', 'description' => 'It is **good**. <script>bad()</script>']);
    Domain::factory()->for($project)->create(['name' => 'Billing']);
    Document::factory()->for($project->account)->for($project)->create(['title' => 'Decisions']);

    $this->actingAs($project->account->owner)->get('/projects/CB')
        ->assertSee(['CodeBearing', 'Billing', 'Decisions'])
        ->assertSee('<strong>good</strong>', escape: false)
        ->assertDontSee('<script>bad()', escape: false);
});

it('returns 404 for another account\'s project', function () {
    Project::factory()->create(['prefix' => 'CB']);

    $this->actingAs(User::factory()->withAccount()->create())->get('/projects/CB')->assertNotFound();
});

it('shows each account its own project when both use a prefix', function () {
    Project::factory()->create(['name' => 'Theirs', 'prefix' => 'CB']);
    $mine = Project::factory()->create(['name' => 'Mine', 'prefix' => 'CB']);

    $this->actingAs($mine->account->owner)->get('/projects/CB')->assertSee('Mine')->assertDontSee('Theirs');
});

it('sends guests to sign in', function () {
    Project::factory()->create(['prefix' => 'CB']);

    $this->get('/projects/CB')->assertRedirect(route('login'));
});

it('creates a document in the project', function () {
    $project = Project::factory()->create();

    Livewire::actingAs($project->account->owner)->test(ShowProject::class, ['prefix' => $project->prefix])
        ->set('documentForm.title', 'Decisions')
        ->call('createDocument')
        ->assertRedirect(route('documents.show', Document::sole()));

    expect($project->documents()->sole()->title)->toBe('Decisions');
});

it('lists the project\'s epics with their status, health and progress', function () {
    $project = Project::factory()->create();
    $epic = Epic::factory()->for($project)->withIssues(3)->create(['name' => 'Local demo', 'status' => EpicStatus::Completed]);
    $project->issues()->first()->status()->associate($project->account->statuses()->where('kind', StatusKind::Done)->sole())->save();
    app(EndRun::class)->handle(Run::factory()->for($epic)->create(), RunResult::Stopped);
    Epic::factory()->for($project)->withIssues(2)->create(['name' => 'Second epic']);
    Epic::factory()->for(Project::factory()->for($project->account))->create(['name' => 'Elsewhere']);

    $this->actingAs($project->account->owner)->get(route('projects.show', $project->prefix))
        ->assertSeeInOrder(['Second epic', 'Planned', 'No runs yet', '0 of 2 finished', 'Local demo', 'Completed', 'Off track', '1 of 3 finished'])
        ->assertDontSee('Elsewhere');
});

it('creates an epic by the signed-in user and opens it', function () {
    $project = Project::factory()->create();

    $page = Livewire::actingAs($project->account->owner)->test(ShowProject::class, ['prefix' => $project->prefix])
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

    Livewire::actingAs($viewer)->test(ShowProject::class, ['prefix' => $project->prefix])
        ->assertDontSee('Add an epic')
        ->set('epicForm', ['name' => 'Local demo', 'summary' => 'One line'])
        ->call('createEpic')
        ->assertForbidden();

    expect(Epic::count())->toBe(0);
});

it('shows the parts of the home page in order', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    $integration = Integration::factory()->for($project->account)->create(['name' => 'My Claude', 'model' => 'Fable 5.2']);
    app(WritePickUp::class)->handle($project, $integration, ['steps' => [['text' => 'Pull the changes', 'command' => 'git pull']]]);
    Document::factory()->for($project->account)->for($project)->create(['title' => 'The plan', 'is_featured' => true]);
    $epic = Epic::factory()->for($project)->withIssues(2)->create(['name' => 'Booking', 'status' => EpicStatus::InProgress]);
    $project->issues()->where('number', 2)->sole()->update(['title' => 'Book a time']);
    $run = Run::factory()->for($epic)->create(['model' => 'Opus 5.6']);
    app(RecordRunOutcome::class)->handle(app(StartRunEntry::class)->handle($run, 'CB-1'), RunOutcome::NeedsReview, ['question' => 'Which color?']);
    FollowUp::factory()->for($project)->create(['text' => 'Ask for keys']);
    foreach (['Manual' => 'Point the domain', 'Found' => 'It is slow'] as $label => $title) {
        Issue::factory()->for($project)->create(['title' => $title])->labels()->attach($project->account->labels()->where('name', $label)->sole());
    }

    $this->actingAs($project->account->owner)->get('/projects/CB')->assertSeeInOrder([
        'Pick up here', 'My Claude · Fable 5.2', 'Pull the changes', 'git pull',
        'Featured documents', 'The plan',
        'Next up', 'CB-2 Book a time',
        'Waiting on you', 'CB-1', 'Which color?', 'Ask for keys', 'Point the domain', 'It is slow',
        'Epics', 'Booking', 'In Progress', 'At risk', '0 of 2 finished',
        'Latest run', 'Run on Booking', 'Running', 'Needs review: 1', 'Opus 5.6',
    ]);
});

it('says why an issue that is next up cannot start', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    Epic::factory()->for($project)->withIssues(1)->create(['status' => EpicStatus::InProgress]);
    $project->issues()->sole()->update(['is_ready' => false]);

    $this->actingAs($project->account->owner)->get('/projects/CB')->assertSee('CB-1 is not marked ready for Claude Code');
});

it('edits Pick up here as the signed-in user, and keeps what is ticked', function () {
    $project = Project::factory()->create();
    $integration = Integration::factory()->for($project->account)->create();
    app(WritePickUp::class)->handle($project, $integration, ['steps' => [['text' => 'One', 'is_done' => true], ['text' => 'Two'], ['text' => 'Three']]]);

    Livewire::actingAs($project->account->owner)->test(ShowProject::class, ['prefix' => $project->prefix])
        ->call('editPickUp')
        ->call('removeStep', 1)
        ->call('raiseStep', 1)
        ->call('addStep')
        ->call('savePickUp')->assertHasErrors('steps.2.text')
        ->set('steps.2.text', 'Four')->set('steps.2.command', 'go')
        ->call('savePickUp')->assertHasNoErrors()->assertSet('editingPickUp', false);

    expect($project->pickUpSteps()->get()->map->only(['text', 'command', 'is_done'])->all())->toBe([
        ['text' => 'Three', 'command' => null, 'is_done' => false],
        ['text' => 'One', 'command' => null, 'is_done' => true],
        ['text' => 'Four', 'command' => 'go', 'is_done' => false],
    ])->and($project->pickUpList()->sole()->author->is($project->account->owner))->toBeTrue();
});

it('ticks a step, and closes follow-ups both ways', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    app(WritePickUp::class)->handle($project, $project->account->owner, ['steps' => [['text' => 'One']]]);
    [$handled, $turned] = FollowUp::factory()->count(2)->for($project)->create();

    Livewire::actingAs($project->account->owner)->test(ShowProject::class, ['prefix' => 'CB'])
        ->call('tickStep', PickUpStep::sole()->public_id, true)
        ->call('closeFollowUp', $handled->public_id)
        ->call('turnIntoIssue', $turned->public_id)
        ->assertDontSee([$handled->text, $turned->text]);

    expect(PickUpStep::sole()->is_done)->toBeTrue()
        ->and($handled->fresh())->isOpen()->toBeFalse()->became_issue_id->toBeNull()
        ->and($turned->fresh()->becameIssue->identifier())->toBe('CB-1');
    $this->get('/issues/CB-1')->assertSee("From the follow-up: {$turned->text}");
});

it('does not reach another project\'s steps or follow-ups', function (string $method, Closure $id, array $more = []) {
    $project = Project::factory()->create();
    $other = Project::factory()->for($project->account)->create();
    app(WritePickUp::class)->handle($other, $project->account->owner, ['steps' => [['text' => 'One']]]);
    $followUp = FollowUp::factory()->for($other)->create();

    Livewire::actingAs($project->account->owner)->test(ShowProject::class, ['prefix' => $project->prefix])
        ->call($method, $id($followUp), ...$more)->assertNotFound();

    expect(PickUpStep::sole()->is_done)->toBeFalse()->and($followUp->fresh()->isOpen())->toBeTrue();
})->with([
    'tickStep' => ['tickStep', fn () => PickUpStep::sole()->public_id, [true]],
    'closeFollowUp' => ['closeFollowUp', fn (FollowUp $followUp) => $followUp->public_id],
    'turnIntoIssue' => ['turnIntoIssue', fn (FollowUp $followUp) => $followUp->public_id],
]);

it('refuses every change by a viewer', function (string $method, ?Closure $arguments = null) {
    $project = Project::factory()->create();
    app(WritePickUp::class)->handle($project, $project->account->owner, ['steps' => [['text' => 'One']]]);
    $followUp = FollowUp::factory()->for($project)->create();
    $viewer = User::factory()->memberOf($project->account, SystemRole::VIEWER)->create();

    Livewire::actingAs($viewer)->test(ShowProject::class, ['prefix' => $project->prefix])
        ->assertDontSee(['Edit steps', 'Edit project', 'Turn into an issue'])
        ->set('documentForm.title', 'Changed')
        ->call($method, ...($arguments === null ? [] : $arguments($followUp)))
        ->assertForbidden();

    expect(PickUpStep::sole()->is_done)->toBeFalse()
        ->and($followUp->fresh()->isOpen())->toBeTrue()
        ->and($project->documents()->count() + $project->issues()->count())->toBe(0);
})->with([
    'savePickUp' => ['savePickUp'],
    'tickStep' => ['tickStep', fn () => [PickUpStep::sole()->public_id, true]],
    'closeFollowUp' => ['closeFollowUp', fn (FollowUp $followUp) => [$followUp->public_id]],
    'turnIntoIssue' => ['turnIntoIssue', fn (FollowUp $followUp) => [$followUp->public_id]],
    'createDocument' => ['createDocument'],
]);
