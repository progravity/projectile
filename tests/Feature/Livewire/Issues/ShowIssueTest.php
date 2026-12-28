<?php

use App\Actions\Epics\AddMilestone;
use App\Actions\Epics\LeaveIssueOut;
use App\Actions\Epics\SetIssueMilestone;
use App\Actions\Epics\UpdateRunOrderRow;
use App\Actions\Issues\AddComment;
use App\Actions\Issues\AddIssueNeed;
use App\Actions\Issues\ChangeIssueStatus;
use App\Actions\Runs\RecordRunOutcome;
use App\Actions\Runs\StartRunEntry;
use App\Enums\RunOutcome;
use App\Enums\StatusKind;
use App\Livewire\Issues\ShowIssue;
use App\Models\Domain;
use App\Models\Epic;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Run;
use App\Models\User;
use JamesGifford\Auth\SystemRole;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

it('shows everything about the issue at its identifier', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    $domain = Domain::factory()->for($project)->create(['name' => 'Billing']);
    $needed = Issue::factory()->for($project)->create(['title' => 'Do this first']);
    $issue = Issue::factory()->for($project)->create([
        'title' => 'Fix the page',
        'description' => 'Make it **good** <script>one()</script>',
        'agent_notes' => 'Look *here* <script>two()</script>',
        'domain_id' => $domain->id,
    ]);
    app(AddIssueNeed::class)->handle($issue, $needed->identifier());
    app(AddComment::class)->handle($issue, User::factory()->create(['name' => 'Ada Example']), ['body' => 'I `agree` <script>three()</script>']);

    $this->actingAs($project->account->owner)->get('/issues/CB-2')
        ->assertSee(['CB-2 Fix the page', 'Billing', 'CB-1', 'Do this first', 'Ada Example', $project->account->owner->name])
        ->assertSee(['<strong>good</strong>', '<em>here</em>', '<code>agree</code>'], escape: false)
        ->assertDontSee(['<script>one()', '<script>two()', '<script>three()'], escape: false);
});

it('returns 404 for another account\'s issue', function () {
    Issue::factory()->for(Project::factory()->create(['prefix' => 'CB']))->create();

    $this->actingAs(User::factory()->withAccount()->create())->get('/issues/CB-1')->assertNotFound();
});

it('sends guests to sign in', function () {
    $this->get('/issues/CB-1')->assertRedirect(route('login'));
});

it('saves the written parts', function () {
    $issue = Issue::factory()->create(['title' => 'Old']);

    Livewire::actingAs($issue->account->owner)->test(ShowIssue::class, ['identifier' => $issue->identifier()])
        ->call('edit')
        ->assertSet('issueForm.title', 'Old')
        ->set('issueForm', ['title' => 'New', 'description' => 'Text', 'agent_notes' => 'Hint'])
        ->call('save')
        ->assertSet('editing', false)
        ->assertSee(['New', 'Text', 'Hint']);

    expect($issue->fresh())->title->toBe('New')->description->toBe('Text')->agent_notes->toBe('Hint');
});

it('saves the status, domain, ready flag and labels', function () {
    $domain = Domain::factory()->create();
    $issue = Issue::factory()->for($domain->project)->create(['description' => READY_DESCRIPTION]);
    $bug = $issue->account->labels()->where('name', 'Bug')->sole();

    Livewire::actingAs($issue->account->owner)->test(ShowIssue::class, ['identifier' => $issue->identifier()])
        ->set('status', 'canceled')
        ->set('domain', $domain->public_id)
        ->set('ready', true)
        ->set('labels', [$bug->public_id])
        ->call('saveFacts')
        ->assertHasNoErrors();

    expect($issue->fresh())
        ->status->kind->toBe(StatusKind::Canceled)
        ->domain_id->toBe($domain->id)
        ->is_ready->toBeTrue()
        ->labels->pluck('name')->all()->toBe(['Bug']);
});

it('saves none of the details when one is refused', function () {
    $issue = Issue::factory()->create();
    $types = $issue->account->labels()->where('group', 'Type')->pluck('public_id')->all();

    Livewire::actingAs($issue->account->owner)->test(ShowIssue::class, ['identifier' => $issue->identifier()])
        ->call('editFacts')
        ->set('status', 'done')
        ->set('labels', $types)
        ->call('saveFacts')
        ->assertSee('An issue can have only one Type label.');

    expect($issue->fresh()->status->kind)->toBe(StatusKind::Backlog);
});

it('rejects a status that does not exist', function () {
    $issue = Issue::factory()->create();

    Livewire::actingAs($issue->account->owner)->test(ShowIssue::class, ['identifier' => $issue->identifier()])
        ->set('status', 'nonsense')
        ->call('saveFacts')
        ->assertHasErrors('status');
});

it('adds and removes a needed issue', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    [, $issue] = Issue::factory()->count(2)->for($project)->create();
    $page = Livewire::actingAs($project->account->owner)->test(ShowIssue::class, ['identifier' => 'CB-2']);

    $page->call('toggleNeedsEditing')->set('needs', 'cb-1')->call('addNeed')->assertHasNoErrors()->assertSet('needs', '');
    expect($issue->needs()->pluck('number')->all())->toBe([1]);

    $page->set('needs', 'CB-9')->call('addNeed')->assertSee('There is no such issue in this project.');

    $page->call('removeNeed', 'CB-1');
    expect($issue->needs()->count())->toBe(0);
});

it('adds a comment from the signed-in user', function () {
    $issue = Issue::factory()->create();
    $member = User::factory()->memberOf($issue->account, SystemRole::MEMBER)->create(['name' => 'Ada Example']);

    Livewire::actingAs($member)->test(ShowIssue::class, ['identifier' => $issue->identifier()])
        ->set('commentForm.body', 'Agreed')
        ->call('addComment')
        ->assertSet('commentForm.body', '')
        ->assertSee(['Ada Example', 'Agreed']);

    expect($issue->comments()->sole()->author->is($member))->toBeTrue();
});

it('refuses every change by a viewer', function (string $method, array $arguments) {
    $issue = Issue::factory()->create(['title' => 'Same']);
    $viewer = User::factory()->memberOf($issue->account, SystemRole::VIEWER)->create();

    Livewire::actingAs($viewer)->test(ShowIssue::class, ['identifier' => $issue->identifier()])
        ->assertDontSee(['Edit issue', 'Add comment'])
        ->set('issueForm.title', 'Changed')
        ->set('status', 'done')
        ->set('commentForm.body', 'Changed')
        ->call($method, ...$arguments)
        ->assertForbidden();

    expect($issue->fresh())->title->toBe('Same')->status->kind->toBe(StatusKind::Backlog)
        ->and($issue->comments()->count())->toBe(0);
})->with([
    'save' => ['save', []],
    'saveFacts' => ['saveFacts', []],
    'addNeed' => ['addNeed', []],
    'removeNeed' => ['removeNeed', ['CB-1']],
    'addComment' => ['addComment', []],
]);

it('cannot be pointed at another issue from the browser', function (string $property) {
    $issue = Issue::factory()->create();

    Livewire::actingAs($issue->account->owner)->test(ShowIssue::class, ['identifier' => $issue->identifier()])
        ->set($property, 'anything');
})->with(['identifier', 'accountId'])->throws(CannotUpdateLockedPropertyException::class);

it('shows its epic, its place in the run order and its run entries', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    $epic = Epic::factory()->for($project)->withIssues(3)->create(['name' => 'Local demo']);
    app(UpdateRunOrderRow::class)->handle($epic, 'CB-2', ['delivers' => 'A page']);
    app(SetIssueMilestone::class)->handle($epic, 'CB-2', app(AddMilestone::class)->handle($epic, ['name' => 'First half'])->public_id);
    $run = Run::factory()->for($epic)->create();
    app(StartRunEntry::class)->handle($run, 'CB-1');
    app(RecordRunOutcome::class)->handle(app(StartRunEntry::class)->handle($run, 'CB-2'), RunOutcome::NeedsReview, [
        'question' => 'Which one?', 'commit' => 'abc1234', 'noticed' => 'Is **odd** <script>bad()</script>',
    ]);

    $this->actingAs($project->account->owner)->get('/issues/CB-2')
        ->assertSeeInOrder(['Run order', '2 of 3 in', 'Local demo', 'A page', 'First half'])
        ->assertSee(['Needs review', 'Which one?', 'abc1234', 'Noticed', route('runs.show', $run)])
        ->assertSee('<strong>odd</strong>', escape: false)
        ->assertDontSee('<script>bad()', escape: false);
});

it('shows why it is left out of the run', function () {
    $epic = Epic::factory()->for(Project::factory()->create(['prefix' => 'CB']))->withIssues(1)->create();
    app(LeaveIssueOut::class)->handle($epic, 'CB-1', ['reason' => 'Needs a decision']);

    $this->actingAs($epic->account->owner)->get('/issues/CB-1')->assertSee('Left out of the run: Needs a decision');
});

it('says which headings are missing when an issue is marked ready', function () {
    $issue = Issue::factory()->create(['description' => '## Context']);

    Livewire::actingAs($issue->account->owner)->test(ShowIssue::class, ['identifier' => $issue->identifier()])
        ->call('editFacts')
        ->set('ready', true)
        ->call('saveFacts')
        ->assertSee('missing the headings “What should happen”, “Constraints”, “Done when”, “How to check”.');

    expect($issue->fresh()->is_ready)->toBeFalse();
});

it('shows the command only when a run could start it', function (StatusKind $status, bool $isReady, bool $needsAnother, bool $isShown) {
    $project = Project::factory()->create(['prefix' => 'CB']);
    Issue::factory()->for($project)->create();
    $issue = Issue::factory()->for($project)->status($status)->create(['is_ready' => $isReady]);
    $needsAnother && app(AddIssueNeed::class)->handle($issue, 'CB-1');

    $page = $this->actingAs($project->account->owner)->get('/issues/CB-2');

    $isShown ? $page->assertSee('/issue-run CB-2') : $page->assertDontSee('/issue-run');
})->with([
    'ready in Todo' => [StatusKind::Todo, true, false, true],
    'not ready' => [StatusKind::Todo, false, false, false],
    'waiting on another issue' => [StatusKind::Todo, true, true, false],
    'in the backlog' => [StatusKind::Backlog, true, false, false],
    'in progress' => [StatusKind::InProgress, true, false, false],
    'done' => [StatusKind::Done, true, false, false],
]);

it('says what an issue still to come waits on', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    Issue::factory()->for($project)->create();
    app(AddIssueNeed::class)->handle(Issue::factory()->for($project)->status(StatusKind::Todo)->ready()->create(), 'CB-1');

    $this->actingAs($project->account->owner)->get('/issues/CB-2')->assertSee('Waiting on CB-1');
    $this->get('/issues/CB-1')->assertSee('Not ready yet')->assertSeeInOrder(['Needed by', 'CB-2']);
});

it('shows its question only while it waits on an answer', function () {
    $epic = Epic::factory()->for(Project::factory()->create(['prefix' => 'CB']))->withIssues(2)->create();
    app(RecordRunOutcome::class)->handle(app(StartRunEntry::class)->handle(Run::factory()->for($epic)->create(), 'CB-1'), RunOutcome::NeedsReview, ['question' => 'Which color?']);
    app(ChangeIssueStatus::class)->handle($epic->project->issues()->where('number', 2)->sole(), StatusKind::InReview);
    $this->actingAs($epic->account->owner);

    $this->get('/issues/CB-1')->assertSeeInOrder(['Waiting on your answer', 'Which color?', 'Answer', 'Runs']);
    $this->get('/issues/CB-2')->assertSee('Check the work')->assertDontSee('Waiting on your answer');

    app(ChangeIssueStatus::class)->handle($epic->project->issues()->where('number', 1)->sole(), StatusKind::Done);
    $this->get('/issues/CB-1')->assertDontSee(['Waiting on your answer', 'Check the work']);
});
