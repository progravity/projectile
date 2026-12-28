<?php

use App\Actions\PickUp\WritePickUp;
use App\Actions\Runs\RecordRunOutcome;
use App\Actions\Runs\StartRunEntry;
use App\Enums\EpicStatus;
use App\Enums\RunOutcome;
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
    Document::factory()->for($project->account)->for($project)->create(['title' => 'Decisions', 'is_featured' => true]);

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

it('shows the parts of the home page in order', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    $integration = Integration::factory()->for($project->account)->create(['name' => 'My Claude', 'model' => 'Fable 5.2']);
    app(WritePickUp::class)->handle($project, $integration, ['steps' => [['text' => 'Pull the changes', 'command' => 'git pull']]]);
    Document::factory()->for($project->account)->for($project)->create(['title' => 'The plan', 'is_featured' => true]);
    $epic = Epic::factory()->for($project)->withIssues(2)->create(['name' => 'Booking', 'status' => EpicStatus::InProgress]);
    $run = Run::factory()->for($epic)->create(['model' => 'Opus 5.6']);
    app(RecordRunOutcome::class)->handle(app(StartRunEntry::class)->handle($run, 'CB-1'), RunOutcome::NeedsReview, ['question' => 'Which color?']);

    Livewire::actingAs($project->account->owner)->test(ShowProject::class, ['prefix' => 'CB'])->assertSeeInOrder([
        'New issue', 'Pick up here', 'Written by My Claude (Fable 5.2)', 'Pull the changes', 'git pull',
        'Waiting on you', 'Which color?', 'Next up', 'Booking run order',
        'Epics', 'Booking', 'At risk', '0 of 2 finished',
        'Latest run', 'Booking', 'Running', '1 needs review', '(Opus 5.6)',
        'Featured documents', 'The plan', 'About', 'Edit project',
    ]);
});

it('says under the title what is in progress', function (int $inProgress, string $sentence) {
    $project = Project::factory()->create(['description' => 'Books times.']);
    Epic::factory()->count($inProgress)->for($project)->withIssues(3)
        ->sequence(['name' => 'Pre-launch'], ['name' => 'Local demo'], ['name' => 'Clients page'])
        ->create(['status' => EpicStatus::InProgress]);
    Epic::factory()->for($project)->create(['status' => EpicStatus::Planned]);
    $project->issues()->first()?->status()->associate($project->account->statuses()->where('kind', StatusKind::Done)->sole())->save();

    Livewire::actingAs($project->account->owner)->test(ShowProject::class, ['prefix' => $project->prefix])
        ->assertSeeInOrder([$project->name, $sentence, 'Pick up here']);
})->with([
    'none' => [0, 'Books times.'],
    'one' => [1, 'Pre-launch is in progress, with 1 of 3 issues finished.'],
    'several' => [3, '3 epics are in progress.'],
]);

it('groups what is waiting by what the person has to do', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    foreach (['Found' => 'It is slow', 'Manual' => 'Point the domain'] as $label => $title) {
        Issue::factory()->for($project)->create(['title' => $title])->labels()->attach($project->account->labels()->where('name', $label)->sole());
    }
    FollowUp::factory()->for($project)->create(['text' => 'Ask for keys']);
    FollowUp::factory()->for($project)->closed()->create(['text' => 'Dealt with']);
    Issue::factory()->for($project)->status(StatusKind::InReview)->create(['title' => 'No question asked']);
    $epic = Epic::factory()->for($project)->withIssues(1)->create();
    $asked = $project->issues()->latest('number')->first();
    $asked->update(['title' => 'Hidden by its question']);
    app(RecordRunOutcome::class)->handle(
        app(StartRunEntry::class)->handle(Run::factory()->for($epic)->create(), $asked->identifier()),
        RunOutcome::NeedsReview, ['question' => 'Which color?'],
    );

    Livewire::actingAs($project->account->owner)->test(ShowProject::class, ['prefix' => 'CB'])
        ->assertSeeInOrder([
            'Waiting on you', '5',
            'Answer', 'Which color?',
            'Decide', 'Ask for keys',
            'Do by hand', 'Point the domain',
            'Review', 'No question asked', 'Check the work', 'It is slow',
            'Next up',
        ])
        ->assertDontSeeText('Hidden by its question')
        ->assertDontSee('Dealt with');
});

it('leaves out a group with nothing in it, and says when nothing is waiting', function () {
    $project = Project::factory()->create();
    $page = Livewire::actingAs($project->account->owner)->test(ShowProject::class, ['prefix' => $project->prefix])
        ->assertSee('Nothing is waiting on you.');
    FollowUp::factory()->for($project)->create();

    $page->refresh()->assertSee('Decide')->assertDontSee(['Nothing is waiting on you.', 'Do by hand', 'Answer']);
});

it('shows five rows of a group before all of them', function () {
    $project = Project::factory()->create();
    FollowUp::factory()->count(7)->for($project)->sequence(fn ($sequence) => ['text' => "Question {$sequence->index}."])->create();

    Livewire::actingAs($project->account->owner)->test(ShowProject::class, ['prefix' => $project->prefix])
        ->assertSee(['Question 4.', 'Show all 7'])->assertDontSee('Question 5.')
        ->call('showAll', 'decide')
        ->assertSee(['Question 4.', 'Question 6.'])->assertDontSee('Show all 7');
});

it('lists what is in progress, then the next issue, then what is to come', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    $epic = Epic::factory()->for($project)->withIssues(9)->create(['status' => EpicStatus::InProgress]);
    $issues = $project->issues()->orderBy('number')->get();
    $run = Run::factory()->for($epic)->create();
    $end = fn (string $issue, RunOutcome $outcome, array $input) => app(RecordRunOutcome::class)
        ->handle(app(StartRunEntry::class)->handle($run, $issue), $outcome, $input);
    $end('CB-1', RunOutcome::NeedsReview, ['question' => 'Which color?', 'checks_passed' => false]);
    $end('CB-2', RunOutcome::Stopped, ['note' => 'No test keys']);
    $end('CB-3', RunOutcome::SetAside, []);
    $issues[3]->needs()->attach($issues[1]);
    $issues[5]->update(['is_ready' => false]);

    Livewire::actingAs($project->account->owner)->test(ShowProject::class, ['prefix' => 'CB'])
        ->assertSeeInOrder([
            'Next up',
            'Now', $issues[1]->title, 'Stopped: No test keys', 'CB-2',
            'Now', $issues[2]->title, 'Set aside', 'CB-3',
            'Next', $issues[4]->title, 'CB-5',
            '2nd', $issues[3]->title, 'Waiting on CB-2', 'CB-4',
            '3rd', $issues[5]->title, 'Not ready yet', 'CB-6',
            '4th', $issues[6]->title, 'CB-7',
        ])
        ->assertDontSeeText([$issues[0]->title, '5th']);

    expect($epic->fresh()->nextIssue()->identifier())->toBe('CB-5');
});

it('calls nothing next when nothing can start', function () {
    $project = Project::factory()->create();
    Epic::factory()->for($project)->withIssues(1)->create(['status' => EpicStatus::InProgress]);
    $project->issues()->sole()->update(['is_ready' => false]);

    Livewire::actingAs($project->account->owner)->test(ShowProject::class, ['prefix' => $project->prefix])
        ->assertSeeInOrder(['Next up', '1st', 'Not ready yet']);
});

it('gives each epic in progress its own list of what is next', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    foreach (['Booking', 'Payments'] as $name) {
        Epic::factory()->for($project)->withIssues(1)->create(['name' => $name, 'status' => EpicStatus::InProgress]);
    }

    Livewire::actingAs($project->account->owner)->test(ShowProject::class, ['prefix' => 'CB'])
        ->assertSeeInOrder(['Next up', 'Booking', 'Next', 'CB-1', 'Payments', 'Next', 'CB-2']);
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
        ->call($method, ...($arguments === null ? [] : $arguments($followUp)))
        ->assertForbidden();

    expect(PickUpStep::sole()->is_done)->toBeFalse()
        ->and($followUp->fresh()->isOpen())->toBeTrue()
        ->and($project->issues()->count())->toBe(0);
})->with([
    'savePickUp' => ['savePickUp'],
    'tickStep' => ['tickStep', fn () => [PickUpStep::sole()->public_id, true]],
    'closeFollowUp' => ['closeFollowUp', fn (FollowUp $followUp) => [$followUp->public_id]],
    'turnIntoIssue' => ['turnIntoIssue', fn (FollowUp $followUp) => [$followUp->public_id]],
]);
