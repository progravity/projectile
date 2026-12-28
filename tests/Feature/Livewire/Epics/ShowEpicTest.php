<?php

use App\Actions\Epics\AddMilestone;
use App\Actions\Epics\LeaveIssueOut;
use App\Actions\Epics\SetIssueMilestone;
use App\Actions\Epics\UpdateRunOrderRow;
use App\Actions\Issues\AddIssueNeed;
use App\Actions\Issues\ChangeIssueStatus;
use App\Actions\Runs\RecordRunOutcome;
use App\Actions\Runs\StartRunEntry;
use App\Enums\EpicStatus;
use App\Enums\RunOutcome;
use App\Enums\StatusKind;
use App\Livewire\Epics\ShowEpic;
use App\Models\Epic;
use App\Models\EpicIssue;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Run;
use App\Models\User;
use Illuminate\Support\Facades\DB;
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

    $this->actingAs($epic->account->owner)->get("/epics/{$epic->public_id}?tab=plan")
        ->assertSee(['Local demo', 'Runs on a laptop', 'In Progress', 'On track', 'local-demo'])
        ->assertSeeInOrder(['Outcome', 'Done means', 'Not included', 'After the run'])
        ->assertSee(['<strong>works</strong>', '<em>green</em>', '<code>cloud</code>', '<del>Rest</del>'], escape: false)
        ->assertSee(['example/app', 'epic/demo', '{issue}: {title}', '5 hours'])
        ->assertSee([route('runs.show', $run), 'Fable 5.2', 'running', route('projects.runs', ['prefix' => 'CB', 'epic' => $epic->public_id])])
        ->assertDontSee('<script>bad()', escape: false);
});

/**
 * Put an issue in a status, as if by hand.
 */
function putIn(Epic $epic, int $number, StatusKind $kind): void
{
    app(ChangeIssueStatus::class)->handle($epic->project->issues()->where('number', $number)->sole(), $kind);
}

/**
 * Have a run end an epic's next issue with an outcome.
 *
 * @param  array<string, mixed>  $input
 */
function endNext(Epic $epic, RunOutcome $outcome, array $input = []): void
{
    $epic = $epic->fresh();
    $run = $epic->latestRun ?? Run::factory()->for($epic)->create();
    app(RecordRunOutcome::class)->handle(app(StartRunEntry::class)->handle($run, $epic->nextIssue()->identifier()), $outcome, $input);
}

it('shows each issue at its place, with only what the user needs to know', function () {
    $epic = shownEpic(8);
    $epic->project->issues()->where('number', 7)->sole()->update(['is_ready' => false]);
    app(AddIssueNeed::class)->handle($epic->project->issues()->where('number', 6)->sole(), 'CB-1');
    app(AddIssueNeed::class)->handle($epic->project->issues()->where('number', 6)->sole(), 'CB-5');
    app(UpdateRunOrderRow::class)->handle($epic, 'CB-6', ['delivers' => 'A page']);
    endNext($epic, RunOutcome::Closed);
    endNext($epic, RunOutcome::NeedsReview, ['question' => 'Which color?', 'checks_passed' => true]);
    endNext($epic, RunOutcome::Stopped, ['note' => 'No test keys']);
    putIn($epic, 4, StatusKind::InReview);
    putIn($epic, 8, StatusKind::Canceled);
    $titles = $epic->project->issues()->orderBy('number')->pluck('title', 'number');

    epicPage($epic)
        ->assertSeeInOrder([
            '1 of 7', 'finished', '2 waiting on you', 'To continue the run', "/epic-run {$epic->slug}", '6 to go',
            '1 is finished', $titles[1], 'CB-1',
            $titles[2], 'Waiting on your answer', 'Which color?', route('issues.show', 'CB-2').'#comments', 'Answer',
            'Now', $titles[3], 'Stopped: No test keys', 'CB-3',
            $titles[4], 'Waiting on you', 'Check the work', 'CB-4',
            'Next', $titles[5], 'CB-5',
            $titles[6], 'CB-6',
            $titles[7], 'Not ready yet', 'CB-7',
            $titles[8], 'Canceled', 'CB-8',
        ])
        ->assertDontSee(['Needs CB', 'Delivers: A page', 'Answer CB-4'])
        ->toggle('showsNeeds')
        ->assertSeeInOrder([$titles[6], 'Needs CB-1, CB-5 (waiting on CB-5)', 'Delivers: A page', $titles[7]]);
});

it('folds each stretch of finished issues', function (array $done, array $lines) {
    $epic = shownEpic(6);
    putIn($epic, 3, StatusKind::InReview);
    foreach ($done as $number) {
        putIn($epic, $number, StatusKind::Done);
    }

    $page = epicPage($epic)->assertSeeInOrder($lines);

    expect(substr_count($page->html(), 'x-bind:aria-expanded'))->toBe(count($lines));
})->with([
    'nothing' => [[], []],
    'one group' => [[1, 2], ['1 and 2 are finished']],
    'groups on both sides of one in review' => [[1, 2, 4, 5, 6], ['1 and 2 are finished', '4 to 6 are finished']],
]);

it('keeps the plan and the run order in the address', function () {
    $epic = shownEpic(1, ['outcome' => 'It works']);

    Livewire::withQueryParams(['tab' => 'plan'])->actingAs($epic->account->owner)
        ->test(ShowEpic::class, ['epicId' => $epic->public_id])
        ->assertSee(['It works', 'Add what done means'])->assertDontSee('1 to go')
        ->set('tab', '')->assertSee('1 to go')->assertDontSee('It works');
});

it('edits, adds and empties one written part at a time', function () {
    $epic = shownEpic(0, ['outcome' => 'Old', 'after_run' => 'Rest']);

    epicPage($epic)->set('tab', 'plan')
        ->call('editPart', 'outcome')->assertSet('partForm.outcome', 'Old')->set('partForm.outcome', 'New')->call('savePart', 'outcome')
        ->call('editPart', 'not_included')->set('partForm.not_included', 'No cloud')->call('savePart', 'not_included')
        ->call('editPart', 'after_run')->set('partForm.after_run', '')->call('savePart', 'after_run')
        ->call('editPart', 'done_means')->set('partForm.done_means', 'Lost')->call('cancelPart', 'done_means')
        ->assertHasNoErrors()->assertSet('partForm', [])
        ->assertSee(['New', 'No cloud', 'Add what comes after the run'])
        ->call('editPart', 'name')->assertNotFound();

    expect($epic->fresh())->outcome->toBe('New')->not_included->toBe('No cloud')->after_run->toBeNull()->done_means->toBeNull();
});

it('says so when there is no run order, milestone, run or plan yet', function () {
    epicPage(shownEpic(0))
        ->assertSee(['No issues in the run order yet.', 'Add an issue to the epic', 'No runs yet.'])
        ->assertDontSee(['/epic-run', 'to go', 'Show needs', 'Milestones', 'All runs', 'Not in this run'])
        ->set('tab', 'plan')
        ->assertSee(['Add the outcome', 'Add what done means', 'Add what is not included', 'Add what comes after the run'])
        ->assertDontSee('Outcome');
});

it('shows an epic that has not started', function () {
    epicPage(shownEpic(3))
        ->assertSeeInOrder(['0 of 3', 'To start the run', '3 to go', 'Next', 'CB-1'])
        ->assertDontSee(['waiting on you', 'To continue the run', 'Now', 'is finished']);
});

it('shows an epic with everything finished, whatever was canceled', function () {
    $epic = shownEpic(4);
    array_map(fn (int $number) => putIn($epic, $number, StatusKind::Done), [1, 2, 3]);
    putIn($epic, 4, StatusKind::Canceled);

    epicPage($epic)
        ->assertSeeInOrder(['3 of 3', 'All 3 are finished', '1 to 3 are finished', 'Canceled'])
        ->assertDontSee(['/epic-run', 'to go', 'Show needs']);
});

it('has no command when a run would find nothing to work on, and says when nothing can start', function () {
    $epic = shownEpic(2);
    putIn($epic, 1, StatusKind::InReview);
    app(AddIssueNeed::class)->handle($epic->project->issues()->where('number', 2)->sole(), 'CB-1');

    epicPage($epic)->assertSee(['/epic-run', 'Nothing is left to run.']);

    putIn($epic, 2, StatusKind::InProgress);

    epicPage($epic)->assertSee('2 to go')->assertDontSee(['/epic-run', 'Nothing is left to run.']);
});

it('puts left-out issues with the same reason on one line', function () {
    $epic = shownEpic(4);
    foreach (['CB-1' => 'Later', 'CB-3' => 'Needs a decision', 'CB-4' => 'Later'] as $issue => $reason) {
        app(LeaveIssueOut::class)->handle($epic, $issue, ['reason' => $reason]);
    }

    epicPage($epic)
        ->assertSeeInOrder(['Not in this run', '3', '2 issues', 'Later', 'CB-1', 'CB-4', 'CB-3', 'Needs a decision'])
        ->call('toggleOrderEditing')->assertSeeInOrder(['Not in this run', 'CB-1', 'Later', 'CB-3', 'CB-4', 'Later']);
});

it('shows the progress of each milestone, in the run or out of it', function () {
    $epic = shownEpic(5);
    [$first, $second] = array_map(fn (string $name) => app(AddMilestone::class)->handle($epic, ['name' => $name]), ['Test kit', 'Audits']);
    app(AddMilestone::class)->handle($epic, ['name' => 'Empty']);
    foreach (['CB-1' => $first, 'CB-2' => $first, 'CB-3' => $first, 'CB-4' => $second] as $issue => $milestone) {
        app(SetIssueMilestone::class)->handle($epic, $issue, $milestone->public_id);
    }
    putIn($epic, 1, StatusKind::Done);
    putIn($epic, 3, StatusKind::Canceled);
    app(LeaveIssueOut::class)->handle($epic, 'CB-4', ['reason' => 'Later']);

    epicPage($epic)->assertSeeInOrder(['Milestones', 'Test kit', '1 of 2 finished', 'Audits', '0 of 1 finished', 'not in this run', 'Empty', 'No issues yet']);
});

it('asks the database as often for 40 issues as for 5', function () {
    $count = function (int $issues): int {
        $project = Project::factory()->create();
        $this->actingAs($project->account->owner);
        $epic = Epic::factory()->for($project)->withIssues($issues)->create();
        $rows = $epic->project->issues()->with('project')->orderBy('number')->get();
        $milestone = app(AddMilestone::class)->handle($epic, ['name' => 'First']);
        foreach ($rows as $index => $issue) {
            $index > 0 && app(AddIssueNeed::class)->handle($issue, $rows[$index - 1]->identifier());
            app(SetIssueMilestone::class)->handle($epic, $issue->identifier(), $milestone->public_id);
        }
        foreach ($rows->reverse()->take(intdiv($issues, 3)) as $issue) {
            app(LeaveIssueOut::class)->handle($epic, $issue->identifier(), ['reason' => 'Later']);
        }
        endNext($epic, RunOutcome::Closed);
        endNext($epic, RunOutcome::NeedsReview, ['question' => 'Which?']);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('epics.show', $epic))->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    expect($count(40))->toBe($count(5));
});

it('returns 404 for another account\'s epic, or by its integer ID', function () {
    $epic = Epic::factory()->create();

    $this->actingAs($epic->account->owner)->get("/epics/{$epic->id}")->assertNotFound();
    $this->actingAs(User::factory()->withAccount()->create())->get("/epics/{$epic->public_id}")->assertNotFound();
});

it('sends guests to sign in', function () {
    $this->get('/epics/'.Epic::factory()->create()->public_id)->assertRedirect(route('login'));
});

it('saves the name, run settings and status', function () {
    $epic = shownEpic(0, ['name' => 'Old']);

    epicPage($epic)->call('edit')
        ->assertSet('epicForm.name', 'Old')
        ->set('epicForm.name', 'New')
        ->set('epicForm.branch', 'epic/new')
        ->set('epicForm.time_cap_hours', '2')
        ->set('status', 'completed')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('editing', false)
        ->assertSee(['New', 'epic/new', '2 hours']);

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

    epicPage($epic)->call('toggleOrderEditing')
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
    $page = epicPage($epic)->call('toggleOrderEditing');

    $page->call('move', 'CB-3', 1)->assertHasNoErrors()->assertSee('CB-3 is now 2 of 3');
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
        ->assertDontSee(['Edit epic', 'Edit order'])
        ->call('toggleOrderEditing')
        ->assertDontSee(['Add an issue to the epic', 'wire:sort='], escape: false)
        ->set('tab', 'plan')->assertSee('Nothing is written yet.')
        ->call('editPart', 'outcome')->assertDontSee('<textarea', escape: false)
        ->set('partForm.outcome', 'Changed')
        ->call('editRow', 'CB-1')
        ->set('epicForm', ['name' => 'Changed'])
        ->set('status', 'completed')
        ->set('issueForm.issue', 'CB-3')
        ->set('milestoneForm.name', 'Second')
        ->set('rowForm', ['delivers' => 'Changed', 'milestone' => '', 'reason' => 'Changed'])
        ->call($method, ...$arguments)
        ->assertForbidden();

    expect($epic->fresh())->name->toBe('Same')->outcome->toBeNull()->status->toBe(EpicStatus::Planned)
        ->and(shownOrder($epic))->toBe([1, 2])
        ->and($epic->epicIssues()->whereNotNull('delivers')->count())->toBe(0)
        ->and($epic->milestones()->pluck('name')->all())->toBe(['First']);
})->with([
    'save' => ['save', []],
    'savePart' => ['savePart', ['outcome']],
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
