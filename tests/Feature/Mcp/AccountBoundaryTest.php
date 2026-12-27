<?php

use App\Actions\Epics\AddMilestone;
use App\Actions\Runs\StartRun;
use App\Actions\Runs\StartRunEntry;
use App\Mcp\Servers\ProjectileServer;
use App\Mcp\Tools;
use App\Models\Change;
use App\Models\Document;
use App\Models\Domain;
use App\Models\Epic;
use App\Models\FollowUp;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\Label;
use App\Models\Project;
use Illuminate\Support\Facades\DB;

/*
 * Another account holds one of everything, under names this account does not
 * use. No tool may show any of it, or change it.
 */
beforeEach(function () {
    $this->integration = Integration::factory()->create();
    Project::factory()->for($this->integration->account)->create(['prefix' => 'OWN']);
    Issue::factory()->for($this->integration->account->projects()->sole())->create();

    $project = Project::factory()->create(['prefix' => 'SEC', 'name' => 'Secret project', 'description' => 'Secret text']);
    $epic = Epic::factory()->for($project)->withIssues(1)->create(['name' => 'Secret epic']);
    $run = app(StartRun::class)->handle($epic, $project->account->owner, ['model' => 'Secret model']);
    app(StartRunEntry::class)->handle($run, 'SEC-1');
    $this->other = [
        'run' => $run->public_id,
        'document' => Document::factory()->for($project->account)->create(['title' => 'Secret document', 'body' => 'Secret text'])->public_id,
        'label' => Label::factory()->for($project->account)->create(['name' => 'Secret label'])->public_id,
        'domain' => Domain::factory()->for($project)->create(['name' => 'Secret domain'])->public_id,
        'milestone' => app(AddMilestone::class)->handle($epic, ['name' => 'Secret milestone'])->public_id,
    ];
    $this->other['project'] = $project->public_id;
    $this->other['issue'] = $project->issues()->sole()->public_id;
    $this->other['followUp'] = FollowUp::factory()->for($project)->create(['text' => 'Secret text'])->public_id;
    $this->otherAccount = $project->account;
});

/**
 * Every row that belongs to an account.
 *
 * @return array<string, mixed>
 */
function everythingIn(int $accountId): array
{
    return collect(['projects', 'domains', 'epics', 'milestones', 'epic_issues', 'issues', 'comments', 'documents', 'labels', 'statuses', 'runs', 'run_entries', 'changes', 'follow_ups', 'pick_up_lists', 'pick_up_steps'])
        ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->where('account_id', $accountId)->orderBy('id')->get()->toArray()])->all();
}

/**
 * Calls that name something of the other account's. A colon marks an ID.
 *
 * @return array<string, array{class-string, array<string, mixed>}>
 */
function reachingCalls(): array
{
    return [
        'get_project' => [Tools\GetProjectTool::class, ['project' => 'SEC']],
        'get_project by ID' => [Tools\GetProjectTool::class, ['project' => ':project']],
        'list_issues by project' => [Tools\ListIssuesTool::class, ['project' => 'SEC']],
        'list_issues by epic' => [Tools\ListIssuesTool::class, ['epic' => 'SEC/secret-epic']],
        'list_issues by label' => [Tools\ListIssuesTool::class, ['label' => ':label']],
        'list_issues by domain' => [Tools\ListIssuesTool::class, ['domain' => ':domain']],
        'get_issue' => [Tools\GetIssueTool::class, ['issue' => 'SEC-1', 'with' => ['comments', 'runs']]],
        'get_issue by ID' => [Tools\GetIssueTool::class, ['issue' => ':issue']],
        'get_epic' => [Tools\GetEpicTool::class, ['epic' => 'SEC/secret-epic']],
        'get_next_issue' => [Tools\GetNextIssueTool::class, ['epic' => 'SEC/secret-epic']],
        'list_documents' => [Tools\ListDocumentsTool::class, ['project' => 'SEC']],
        'get_document' => [Tools\GetDocumentTool::class, ['document' => ':document']],
        'get_run' => [Tools\GetRunTool::class, ['run' => ':run']],
        'update_project' => [Tools\UpdateProjectTool::class, ['project' => 'SEC', 'name' => 'Mine']],
        'update_project with its domain' => [Tools\UpdateProjectTool::class, ['project' => 'OWN', 'remove_domains' => [':domain']]],
        'create_issue' => [Tools\CreateIssueTool::class, ['project' => 'SEC', 'title' => 'Mine']],
        'create_issue in its epic' => [Tools\CreateIssueTool::class, ['project' => 'OWN', 'title' => 'Mine', 'epic' => 'SEC/secret-epic']],
        'update_issue' => [Tools\UpdateIssueTool::class, ['issue' => 'SEC-1', 'title' => 'Mine']],
        'update_issue with its label' => [Tools\UpdateIssueTool::class, ['issue' => 'OWN-1', 'labels' => [':label']]],
        'update_issue adding its label' => [Tools\UpdateIssueTool::class, ['issue' => 'OWN-1', 'add_labels' => [':label']]],
        'update_issue removing its label' => [Tools\UpdateIssueTool::class, ['issue' => 'OWN-1', 'remove_labels' => [':label']]],
        'update_issue with its domain' => [Tools\UpdateIssueTool::class, ['issue' => 'OWN-1', 'domain' => ':domain']],
        'update_issue with its issue' => [Tools\UpdateIssueTool::class, ['issue' => 'OWN-1', 'needs' => ['SEC-1']]],
        'update_issue adding its issue' => [Tools\UpdateIssueTool::class, ['issue' => 'OWN-1', 'add_needs' => ['SEC-1']]],
        'update_issue removing its issue' => [Tools\UpdateIssueTool::class, ['issue' => 'OWN-1', 'remove_needs' => ['SEC-1']]],
        'update_issue adding its issue by ID' => [Tools\UpdateIssueTool::class, ['issue' => 'OWN-1', 'add_needs' => [':issue']]],
        'add_agent_note' => [Tools\AddAgentNoteTool::class, ['issue' => 'SEC-1', 'note' => 'Mine']],
        'add_comment' => [Tools\AddCommentTool::class, ['issue' => 'SEC-1', 'body' => 'Mine']],
        'create_epic' => [Tools\CreateEpicTool::class, ['project' => 'SEC', 'name' => 'Mine', 'summary' => 'Mine']],
        'update_epic' => [Tools\UpdateEpicTool::class, ['epic' => 'SEC/secret-epic', 'status' => 'canceled']],
        'arrange_epic' => [Tools\ArrangeEpicTool::class, ['epic' => 'SEC/secret-epic', 'issue' => 'SEC-1', 'action' => 'leave_out', 'reason' => 'Mine']],
        'create_document' => [Tools\CreateDocumentTool::class, ['title' => 'Mine', 'project' => 'SEC']],
        'update_document' => [Tools\UpdateDocumentTool::class, ['document' => ':document', 'title' => 'Mine']],
        'edit_text of an issue' => [Tools\EditTextTool::class, ['on' => 'SEC-1', 'part' => 'description', 'action' => 'append', 'text' => 'Mine']],
        'edit_text of an epic' => [Tools\EditTextTool::class, ['on' => 'SEC/secret-epic', 'part' => 'outcome', 'action' => 'append', 'text' => 'Mine']],
        'edit_text of a project' => [Tools\EditTextTool::class, ['on' => 'SEC', 'part' => 'description', 'action' => 'append', 'text' => 'Mine']],
        'edit_text of an issue by ID' => [Tools\EditTextTool::class, ['on' => ':issue', 'part' => 'description', 'action' => 'append', 'text' => 'Mine']],
        'edit_text of a project by ID' => [Tools\EditTextTool::class, ['on' => ':project', 'part' => 'description', 'action' => 'append', 'text' => 'Mine']],
        'edit_text of a document' => [Tools\EditTextTool::class, ['on' => ':document', 'part' => 'body', 'action' => 'append', 'text' => 'Mine']],
        'start_run on an epic' => [Tools\StartRunTool::class, ['on' => 'SEC/secret-epic', 'model' => 'Mine']],
        'start_run on an issue' => [Tools\StartRunTool::class, ['on' => 'SEC-1', 'model' => 'Mine']],
        'start_entry' => [Tools\StartEntryTool::class, ['run' => ':run', 'issue' => 'SEC-1']],
        'end_entry' => [Tools\EndEntryTool::class, ['run' => ':run', 'issue' => 'SEC-1', 'outcome' => 'closed']],
        'update_run' => [Tools\UpdateRunTool::class, ['run' => ':run', 'summary' => 'Mine']],
        'get_waiting_on_you' => [Tools\GetWaitingOnYouTool::class, ['project' => 'SEC']],
        'list_follow_ups' => [Tools\ListFollowUpsTool::class, ['project' => 'SEC']],
        'add_follow_up' => [Tools\AddFollowUpTool::class, ['project' => 'SEC', 'text' => 'Mine']],
        'add_follow_up from its run' => [Tools\AddFollowUpTool::class, ['project' => 'OWN', 'text' => 'Mine', 'run' => ':run']],
        'add_follow_up from its issue' => [Tools\AddFollowUpTool::class, ['project' => 'OWN', 'text' => 'Mine', 'issue' => 'SEC-1']],
        'close_follow_up' => [Tools\CloseFollowUpTool::class, ['follow_up' => ':followUp', 'as' => 'handled']],
        'write_pick_up_here' => [Tools\WritePickUpHereTool::class, ['project' => 'SEC', 'steps' => [['text' => 'Mine']]]],
        'update_project with facts' => [Tools\UpdateProjectTool::class, ['project' => 'SEC', 'workflow' => ['notes' => 'Mine']]],
        'update_document featured' => [Tools\UpdateDocumentTool::class, ['document' => ':document', 'featured' => true]],
        'end_run' => [Tools\EndRunTool::class, ['run' => ':run', 'result' => 'stopped']],
    ];
}

it('refuses to reach into another account', function (string $tool, array $arguments) {
    array_walk_recursive($arguments, function (mixed &$value): void {
        $value = is_string($value) && str_starts_with($value, ':') ? $this->other[substr($value, 1)] : $value;
    });
    $before = everythingIn($this->otherAccount->id);
    $changes = Change::count();

    callTool($this->integration, $tool, $arguments)->assertHasErrors()->assertDontSee(['Secret text', 'Secret project']);

    expect(everythingIn($this->otherAccount->id))->toEqual($before)->and(Change::count())->toBe($changes);
})->with(reachingCalls());

it('reads only its own account when nothing is named', function (string $tool) {
    callTool($this->integration, $tool)->assertOk()->assertDontSee(['Secret', 'SEC']);
})->with([Tools\GetAccountTool::class, Tools\ListProjectsTool::class, Tools\ListIssuesTool::class, Tools\ListDocumentsTool::class, Tools\ListFollowUpsTool::class]);

it('creates projects and documents in its own account', function () {
    $before = everythingIn($this->otherAccount->id);

    callTool($this->integration, Tools\CreateProjectTool::class, ['name' => 'Mine', 'prefix' => 'SEC'])->assertOk();
    callTool($this->integration, Tools\CreateDocumentTool::class, ['title' => 'Mine'])->assertOk();

    expect($this->integration->account->projects()->where('prefix', 'SEC')->sole()->name)->toBe('Mine')
        ->and($this->integration->account->documents()->sole()->title)->toBe('Mine')
        ->and(everythingIn($this->otherAccount->id))->toEqual($before);
});

it('is tested for every tool', function () {
    $tested = [
        ...array_column(reachingCalls(), 0),
        Tools\GetAccountTool::class, Tools\ListProjectsTool::class, Tools\CreateProjectTool::class,
    ];

    expect(array_diff((new ReflectionClass(ProjectileServer::class))->getDefaultProperties()['tools'], $tested))->toBe([]);
});
