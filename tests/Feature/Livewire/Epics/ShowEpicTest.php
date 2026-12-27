<?php

use App\Actions\Epics\AddMilestone;
use App\Actions\Epics\LeaveIssueOut;
use App\Actions\Epics\UpdateRunOrderRow;
use App\Actions\Issues\AddIssueNeed;
use App\Actions\Issues\ChangeIssueStatus;
use App\Enums\EpicStatus;
use App\Enums\StatusKind;
use App\Livewire\Epics\ShowEpic;
use App\Models\Epic;
use App\Models\EpicIssue;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Run;
use App\Models\User;
use JamesGifford\Auth\SystemRole;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/**
 * An epic whose run order holds CB-1, CB-2 and so on, all ready and in Todo.
 *
 * @param  array<string, mixed>  $attributes
 */
function shownEpic(int $issues, array $attributes = []): Epic
{
    return Epic::factory()->for(Project::factory()->create(['prefix' => 'CB']))->withIssues($issues)->create($attributes);
}

function epicPage(Epic $epic, ?User $user = null): Testable
{
    return Livewire::actingAs($user ?? $epic->account->owner)->test(ShowEpic::class, ['epicId' => $epic->public_id]);
}

/**
 * @return array<int, int>
 */
function shownOrder(Epic $epic): array
{
    return $epic->runOrder()->with('issue')->get()->map(fn (EpicIssue $row) => $row->issue->number)->all();
}

it('shows the written parts, run settings and runs', function () {
    $epic = shownEpic(0, [
        'name' => 'Local demo', 'summary' => 'Runs on a laptop', 'status' => EpicStatus::InProgress,
        'outcome' => 'It **works** <script>bad()</script>', 'done_means' => 'All *green*', 'not_included' => 'No `cloud`', 'after_run' => '~~Rest~~ go',
        'repository' => 'example/app', 'branch' => 'epic/demo', 'commit_message_form' => '{issue}: {title}', 'time_cap_hours' => 5,
    ]);
    $run = Run::factory()->for($epic)->create(['model' => 'Fable 5.2']);

    $this->actingAs($epic->account->owner)->get("/epics/{$epic->public_id}")
        ->assertSee(['Local demo', 'Runs on a laptop', 'In Progress', 'On track', 'local-demo'])
        ->assertSee(['<strong>works</strong>', '<em>green</em>', '<code>cloud</code>', '<del>Rest</del>'], escape: false)
        ->assertSee(['example/app', 'epic/demo', '{issue}: {title}', '5 hours'])
        ->assertSee([route('runs.show', $run), 'Fable 5.2', 'Running'])
        ->assertDontSee('<script>bad()', escape: false);
});

it('shows the run order with the next issue marked and what waiting rows wait on', function () {
    $epic = shownEpic(4);
    app(ChangeIssueStatus::class)->handle($epic->project->issues()->where('number', 1)->sole(), StatusKind::InProgress);
    app(AddIssueNeed::class)->handle($epic->project->issues()->where('number', 2)->sole(), 'CB-1');
    app(UpdateRunOrderRow::class)->handle($epic, 'CB-2', ['delivers' => 'A page']);
    app(LeaveIssueOut::class)->handle($epic, 'CB-4', ['reason' => 'Needs a decision']);

    epicPage($epic)
        ->assertSeeInOrder(['CB-1', 'In Progress', 'CB-2', 'Delivers: A page', 'Needs: CB-1', 'Waiting on CB-1', 'Todo', 'CB-3', 'Next', 'Left out of the run', 'CB-4', 'Needs a decision']);
});

it('returns 404 for another account\'s epic, or by its integer ID', function () {
    $epic = Epic::factory()->create();

    $this->actingAs($epic->account->owner)->get("/epics/{$epic->id}")->assertNotFound();
    $this->actingAs(User::factory()->withAccount()->create())->get("/epics/{$epic->public_id}")->assertNotFound();
});

it('sends guests to sign in', function () {
    $this->get('/epics/'.Epic::factory()->create()->public_id)->assertRedirect(route('login'));
});

it('saves the written parts, run settings and status', function () {
    $epic = shownEpic(0, ['name' => 'Old']);

    epicPage($epic)->call('edit')
        ->assertSet('epicForm.name', 'Old')
        ->set('epicForm.name', 'New')
        ->set('epicForm.outcome', 'It works')
        ->set('epicForm.branch', 'epic/new')
        ->set('epicForm.time_cap_hours', '2')
        ->set('status', 'completed')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('editing', false)
        ->assertSee(['It works', 'epic/new', '2 hours']);

    expect($epic->fresh())->name->toBe('New')->status->toBe(EpicStatus::Completed)->time_cap_hours->toBe(2);
});

it('saves nothing when the status does not exist or a field is refused', function () {
    $epic = shownEpic(0, ['name' => 'Old']);
    $page = epicPage($epic)->call('edit')->set('epicForm.name', 'New');

    $page->set('status', 'nonsense')->call('save')->assertHasErrors('epicForm.status');
    $page->set('status', 'completed')->set('epicForm.summary', '')->call('save')->assertHasErrors('epicForm.summary');

    expect($epic->fresh())->name->toBe('Old')->status->toBe(EpicStatus::Planned);
});

it('adds, changes and removes milestones', function () {
    $epic = shownEpic(0);
    $page = epicPage($epic)->call('edit')->set('milestoneForm.name', 'First')->set('milestoneForm.description', 'The start')->call('addMilestone');
    $id = $epic->milestones()->sole()->public_id;

    $page->assertSet("milestoneForms.{$id}.description", 'The start');
    $page->set("milestoneForms.{$id}.name", '')->call('saveMilestone', $id)->assertHasErrors("milestoneForms.{$id}.name");
    $page->set("milestoneForms.{$id}", ['name' => 'Last', 'description' => 'The **end**'])->call('saveMilestone', $id);
    expect($epic->milestones()->sole())->name->toBe('Last')->description->toBe('The **end**');
    epicPage($epic)->assertSeeHtml('The <strong>end</strong>');

    $page->call('removeMilestone', $id);
    expect($epic->milestones()->count())->toBe(0);
});

it('adds an issue to the run order', function () {
    $epic = shownEpic(1);
    Issue::factory()->for($epic->project)->create();

    epicPage($epic)
        ->set('issueForm', ['issue' => 'CB-9', 'delivers' => 'A page'])
        ->call('addIssue')
        ->assertSee('There is no such issue in this project.')
        ->set('issueForm.issue', 'CB-2')
        ->call('addIssue')
        ->assertHasNoErrors()
        ->assertSet('issueForm.issue', '')
        ->assertSee('Delivers: A page');

    expect(shownOrder($epic))->toBe([1, 2]);
});

it('moves a dropped row, counting places from 0, and says why a move is refused', function () {
    $epic = shownEpic(3);
    app(AddIssueNeed::class)->handle($epic->project->issues()->where('number', 3)->sole(), 'CB-1');
    $page = epicPage($epic);

    $page->call('move', 'CB-3', 1)->assertHasNoErrors();
    expect(shownOrder($epic))->toBe([1, 3, 2]);

    $page->call('move', 'CB-3', 0)->assertSee('CB-3 needs CB-1, so CB-1 must come first in the run order.');
    expect(shownOrder($epic))->toBe([1, 3, 2]);
});

it('edits what a row delivers and its milestone', function () {
    $epic = shownEpic(1);
    $milestone = app(AddMilestone::class)->handle($epic, ['name' => 'First half']);

    epicPage($epic)->call('editRow', 'CB-1')
        ->set('rowForm.delivers', 'A page')
        ->set('rowForm.milestone', $milestone->public_id)
        ->call('saveRow')
        ->assertHasNoErrors()
        ->assertSet('editingIssue', '');

    expect($epic->epicIssues()->sole())->delivers->toBe('A page')->milestone_id->toBe($milestone->id);
});

it('leaves an issue out, puts it back and removes it', function () {
    $epic = shownEpic(2);
    $page = epicPage($epic)->call('editRow', 'CB-1');

    $page->call('leaveOut')->assertHasErrors('rowForm.reason');
    $page->set('rowForm.reason', 'Later')->call('leaveOut')->assertHasNoErrors();
    expect(shownOrder($epic))->toBe([2])->and($epic->leftOut()->sole()->left_out_reason)->toBe('Later');

    $page->call('editRow', 'CB-1')->assertSet('rowForm.reason', 'Later')->call('putInRunOrder');
    expect(shownOrder($epic))->toBe([2, 1]);

    $page->call('editRow', 'CB-2')->call('removeIssue');
    expect(shownOrder($epic))->toBe([1])->and(EpicIssue::count())->toBe(1);
});

it('refuses every change by a viewer', function (string $method, array $arguments) {
    $epic = shownEpic(2, ['name' => 'Same']);
    Issue::factory()->for($epic->project)->create();
    app(AddMilestone::class)->handle($epic, ['name' => 'First']);
    $viewer = User::factory()->memberOf($epic->account, SystemRole::VIEWER)->create();
    $arguments = array_map(fn ($argument) => $argument === 'milestone' ? $epic->milestones()->sole()->public_id : $argument, $arguments);

    epicPage($epic, $viewer)
        ->assertDontSee(['Edit epic', 'Add an issue to the epic', 'wire:sort='], escape: false)
        ->call('editRow', 'CB-1')
        ->set('epicForm', ['name' => 'Changed'])
        ->set('status', 'completed')
        ->set('issueForm.issue', 'CB-3')
        ->set('milestoneForm.name', 'Second')
        ->set('rowForm', ['delivers' => 'Changed', 'milestone' => '', 'reason' => 'Changed'])
        ->call($method, ...$arguments)
        ->assertForbidden();

    expect($epic->fresh())->name->toBe('Same')->status->toBe(EpicStatus::Planned)
        ->and(shownOrder($epic))->toBe([1, 2])
        ->and($epic->epicIssues()->whereNotNull('delivers')->count())->toBe(0)
        ->and($epic->milestones()->pluck('name')->all())->toBe(['First']);
})->with([
    'save' => ['save', []],
    'addMilestone' => ['addMilestone', []],
    'saveMilestone' => ['saveMilestone', ['milestone']],
    'removeMilestone' => ['removeMilestone', ['milestone']],
    'addIssue' => ['addIssue', []],
    'move' => ['move', ['CB-1', 1]],
    'saveRow' => ['saveRow', []],
    'leaveOut' => ['leaveOut', []],
    'removeIssue' => ['removeIssue', []],
    'putInRunOrder' => ['putInRunOrder', []],
]);

it('cannot be pointed at another epic from the browser', function (string $property) {
    epicPage(shownEpic(0))->set($property, 'anything');
})->with(['epicId', 'accountId'])->throws(CannotUpdateLockedPropertyException::class);
