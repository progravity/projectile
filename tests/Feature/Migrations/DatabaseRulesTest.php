<?php

use App\Actions\Epics\AddMilestone;
use App\Actions\Epics\SetIssueMilestone;
use App\Actions\FollowUps\TurnFollowUpIntoIssue;
use App\Actions\Issues\AddComment;
use App\Actions\Issues\AddIssueNeed;
use App\Actions\PickUp\WritePickUp;
use App\Actions\Projects\AddDomain;
use App\Actions\Runs\StartRun;
use App\Actions\Runs\StartRunEntry;
use App\Enums\EpicStatus;
use App\Enums\IntegrationRole;
use App\Enums\RunOutcome;
use App\Enums\RunResult;
use App\Models\Document;
use App\Models\Epic;
use App\Models\FollowUp;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\Project;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * What the database refuses by itself. Every write here goes around the app's
 * own checks.
 */

/**
 * A project with a row in every table that has a parent in an account.
 */
function projectWithEverything(): Project
{
    $project = Project::factory()->create(['prefix' => 'CB']);
    $owner = $project->account->owner;
    $domain = app(AddDomain::class)->handle($project, ['name' => 'Pages']);
    $epic = Epic::factory()->for($project)->withIssues(1)->create();
    $issue = $project->issues()->sole();
    $needed = Issue::factory()->for($project)->create();

    $milestone = app(AddMilestone::class)->handle($epic, ['name' => 'First']);
    app(SetIssueMilestone::class)->handle($epic, 'CB-1', $milestone->public_id);
    $issue->domain()->associate($domain)->save();
    $issue->labels()->attach($project->account->labels()->firstOrFail());
    app(AddComment::class)->handle($issue, $owner, ['body' => 'Hello']);
    Document::factory()->for($project)->for($project->account)->create();
    app(WritePickUp::class)->handle($project, $owner, ['steps' => [['text' => 'Go on']]]);

    $run = app(StartRun::class)->handle($epic, $owner, ['model' => 'Fable 5.2']);
    app(StartRunEntry::class)->handle($run, 'CB-1');
    app(StartRun::class)->handle($issue, $owner, ['model' => 'Fable 5.2']);
    app(AddIssueNeed::class)->handle($issue, $needed->identifier());

    $followUp = FollowUp::factory()->for($project)->for($run)->for($issue)->create();
    app(TurnFollowUpIntoIssue::class)->handle($followUp, $owner);

    return $project;
}

it('refuses a row whose parent is in another account', function (string $table, string $column, Closure $parentIn) {
    $account = projectWithEverything()->account;
    $rows = DB::table($table)->where('account_id', $account->id)->whereNotNull($column);
    $other = Project::factory()->create();
    $before = $rows->get();

    expect($before)->not->toBeEmpty()
        ->and(fn () => $rows->update([$column => $parentIn($other)]))->toThrow(QueryException::class, 'FOREIGN KEY')
        ->and($rows->get())->toEqual($before);
})->with(function (): array {
    $project = fn (Project $other) => $other->id;
    $issue = fn (Project $other) => Issue::factory()->for($other)->create(['number' => 99])->id;
    $epic = fn (Project $other) => Epic::factory()->for($other)->create()->id;
    $milestone = fn (Project $other) => app(AddMilestone::class)->handle(Epic::factory()->for($other)->create(), ['name' => 'Theirs'])->id;
    $run = fn (Project $other) => app(StartRun::class)->handle(Epic::factory()->for($other)->create(), $other->account->owner, ['model' => 'Theirs'])->id;

    return [
        'a domain’s project' => ['domains', 'project_id', $project],
        'an issue’s project' => ['issues', 'project_id', $project],
        'an issue’s status' => ['issues', 'status_id', fn (Project $other) => $other->account->statuses()->firstOrFail()->id],
        'an issue’s domain' => ['issues', 'domain_id', fn (Project $other) => app(AddDomain::class)->handle($other, ['name' => 'Theirs'])->id],
        'an issue’s label' => ['issue_label', 'label_id', fn (Project $other) => $other->account->labels()->firstOrFail()->id],
        'a label’s issue' => ['issue_label', 'issue_id', $issue],
        'an issue’s need' => ['issue_need', 'needed_issue_id', $issue],
        'a need’s issue' => ['issue_need', 'issue_id', $issue],
        'a comment’s issue' => ['comments', 'issue_id', $issue],
        'a document’s project' => ['documents', 'project_id', $project],
        'an epic’s project' => ['epics', 'project_id', $project],
        'a milestone’s epic' => ['milestones', 'epic_id', $epic],
        'an issue’s epic' => ['epic_issues', 'epic_id', $epic],
        'an epic’s issue' => ['epic_issues', 'issue_id', $issue],
        'an issue’s milestone' => ['epic_issues', 'milestone_id', $milestone],
        'a run’s project' => ['runs', 'project_id', $project],
        'a run’s epic' => ['runs', 'epic_id', $epic],
        'a run’s issue' => ['runs', 'issue_id', $issue],
        'an entry’s run' => ['run_entries', 'run_id', $run],
        'an entry’s issue' => ['run_entries', 'issue_id', $issue],
        'a follow-up’s project' => ['follow_ups', 'project_id', $project],
        'a follow-up’s run' => ['follow_ups', 'run_id', $run],
        'a follow-up’s issue' => ['follow_ups', 'issue_id', $issue],
        'the issue a follow-up became' => ['follow_ups', 'became_issue_id', $issue],
        'the project of a Pick up here' => ['pick_up_lists', 'project_id', $project],
        'the project of a step' => ['pick_up_steps', 'project_id', $project],
    ];
});

it('holds every link between rows of an account to that account', function () {
    $owned = collect(Schema::getTableListing(schemaQualified: false))
        ->filter(fn (string $table) => Schema::hasColumn($table, 'account_id'));
    $keys = $owned->flatMap(fn (string $table) => collect(Schema::getForeignKeys($table))
        ->filter(fn (array $key) => $owned->contains($key['foreign_table']))
        ->map(fn (array $key) => ['link' => "{$table}.{$key['columns'][0]}", 'held' => in_array('account_id', $key['columns'], true)]));

    expect($keys)->not->toBeEmpty()
        ->and($keys->pluck('link')->unique()->diff($keys->where('held', true)->pluck('link'))->values()->all())->toBe([]);
});

it('still empties a link to a deleted row, and nothing else of the row', function () {
    $project = projectWithEverything();
    $issue = $project->issues()->where('number', 1)->sole();

    DB::table('domains')->where('project_id', $project->id)->delete();
    DB::table('milestones')->where('account_id', $project->account_id)->delete();
    DB::table('runs')->where('project_id', $project->id)->delete();

    expect($issue->fresh())->domain_id->toBeNull()->account_id->toBe($project->account_id)
        ->and($issue->epicIssue()->sole())->milestone_id->toBeNull()->account_id->toBe($project->account_id)
        ->and($project->followUps()->sole())->run_id->toBeNull()->issue_id->toBe($issue->id)->account_id->toBe($project->account_id);
});

it('still deletes everything in a deleted project', function () {
    $project = projectWithEverything();

    DB::table('projects')->where('id', $project->id)->delete();

    foreach (['issues', 'issue_label', 'issue_need', 'epics', 'epic_issues', 'runs', 'run_entries', 'follow_ups', 'pick_up_steps'] as $table) {
        $this->assertDatabaseEmpty($table);
    }
});

it('refuses two rows of a run order in one position', function () {
    $epic = Epic::factory()->withIssues(2)->create();

    expect(fn () => DB::table('epic_issues')->where('epic_id', $epic->id)->where('position', 2)->update(['position' => 1]))
        ->toThrow(QueryException::class);
    expect($epic->runOrder()->pluck('position')->all())->toBe([1, 2]);
});

it('refuses an issue that needs itself', function () {
    $issue = Issue::factory()->create();

    expect(fn () => DB::table('issue_need')->insert([
        'account_id' => $issue->account_id, 'issue_id' => $issue->id, 'needed_issue_id' => $issue->id,
    ]))->toThrow(QueryException::class, 'issue_need_other_issue_check');
    $this->assertDatabaseEmpty('issue_need');
});

it('refuses a run on neither an epic nor an issue, or on both', function (bool $onBoth) {
    $epic = Epic::factory()->withIssues(1)->create();
    $run = app(StartRun::class)->handle($epic, $epic->account->owner, ['model' => 'Fable 5.2']);
    $row = (array) DB::table('runs')->sole();
    $subjects = $onBoth ? ['issue_id' => $epic->project->issues()->sole()->id] : ['epic_id' => null];

    expect(fn () => DB::table('runs')->where('id', $run->id)->update($subjects))
        ->toThrow(QueryException::class, 'runs_epic_or_issue_check')
        ->and(fn () => DB::table('runs')->insert([...$row, 'id' => null, 'public_id' => 'run_other', ...$subjects]))
        ->toThrow(QueryException::class, 'runs_epic_or_issue_check');
    $this->assertDatabaseCount('runs', 1);
})->with(['neither' => false, 'both' => true]);

it('refuses two follow-ups turned into the same issue', function () {
    $issue = Issue::factory()->create();
    [$first, $second] = FollowUp::factory()->count(2)->for($issue->project)->create();
    $became = fn (FollowUp $followUp) => DB::table('follow_ups')->where('id', $followUp->id)->update(['became_issue_id' => $issue->id]);
    $became($first);

    expect(fn () => $became($second))->toThrow(QueryException::class)
        ->and($second->fresh()->became_issue_id)->toBeNull();
});

it('refuses an unknown value and takes every known one', function (string $table, string $column, string $check, array $known) {
    projectWithEverything();
    Integration::factory()->create();
    $id = DB::table($table)->min('id');
    $set = fn (string $value) => DB::table($table)->where('id', $id)->update([$column => $value]);

    foreach (['unknown', '', strtoupper($known[0]->value), "{$known[0]->value} "] as $value) {
        expect(fn () => $set($value))->toThrow(QueryException::class, $check);
    }

    foreach ($known as $case) {
        $set($case->value);
        $this->assertDatabaseHas($table, ['id' => $id, $column => $case->value]);
    }
})->with([
    'an epic’s status' => ['epics', 'status', 'epics_status_check', EpicStatus::cases()],
    'a run’s result' => ['runs', 'result', 'runs_result_check', RunResult::cases()],
    'an entry’s outcome' => ['run_entries', 'outcome', 'run_entries_outcome_check', RunOutcome::cases()],
    'an integration’s role' => ['integrations', 'role', 'integrations_role_check', IntegrationRole::cases()],
]);

// A new account starts with a status of every kind, so only the unknown ones are left to try.
it('refuses a status of an unknown kind', function (string $kind) {
    $status = Project::factory()->create()->account->statuses()->firstOrFail();

    expect(fn () => DB::table('statuses')->where('id', $status->id)->update(['kind' => $kind]))
        ->toThrow(QueryException::class, 'statuses_kind_check');
})->with(['unknown', '', 'BACKLOG', 'backlog ']);

it('stores the time the app writes, in UTC', function () {
    if (DB::getDriverName() !== 'mysql') {
        $this->markTestSkipped('Only MySQL converts times.');
    }

    $this->travelTo('2026-07-01 12:00:00');
    $project = Project::factory()->create();

    expect(DB::table('projects')->where('id', $project->id)->selectRaw('unix_timestamp(created_at) as seconds')->value('seconds'))
        ->toEqual(now()->getTimestamp());
});
