<?php

use App\Enums\EpicStatus;
use App\Enums\StatusKind;
use App\Mcp\Tools\CreateIssueTool;
use App\Models\Account;
use App\Models\Change;
use App\Models\Document;
use App\Models\Epic;
use App\Models\EpicIssue;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\Project;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

const LINEAR_KEY = 'lin_api_secret_0123456789';

beforeEach(function () {
    config(['services.linear.key' => LINEAR_KEY]);
    Http::preventStrayRequests();
    $this->account = owner()->currentAccount;
    $this->linear = new ArrayObject(array_fill_keys([
        'teams', 'issueLabels', 'projects', 'projectMilestones', 'projectUpdates',
        'issues', 'issueRelations', 'comments', 'documents', 'attachments',
    ], []));
    $this->linear['teams'][] = linearItem('team', ['name' => 'CodeBearing', 'key' => 'CB']);

    // Linear answers in pages. Two things to a page makes every longer list need several.
    Http::fake(['api.linear.app/graphql' => function (Request $request) {
        preg_match('/\{ (\w+)\(/', $request['query'], $list);
        $start = (int) ($request['variables']['after'] ?? 0);
        $items = $this->linear[$list[1]];

        return Http::response(['data' => [$list[1] => [
            'nodes' => array_slice($items, $start, 2),
            'pageInfo' => ['hasNextPage' => count($items) > $start + 2, 'endCursor' => (string) ($start + 2)],
        ]]]);
    }]);
});

/**
 * @param  array<string, mixed>  $fields
 * @return array<string, mixed>
 */
function linearItem(string $id, array $fields = []): array
{
    return ['id' => $id, 'createdAt' => '2026-12-04T05:44:06.466Z', 'updatedAt' => '2026-12-05T09:08:27.681Z', 'archivedAt' => null, ...$fields];
}

/**
 * Add an issue to the faked workspace. Its ID is its identifier in lower case.
 *
 * @param  array<string, mixed>  $fields
 */
function linearIssue(int $number, array $fields = [], string $type = 'unstarted', string $status = 'Todo', string $team = 'team', string $prefix = 'CB'): void
{
    test()->linear['issues'][] = linearItem(strtolower("{$prefix}-{$number}"), [
        'number' => $number, 'identifier' => "{$prefix}-{$number}", 'title' => "Issue {$number}", 'description' => null, 'trashed' => null,
        'team' => ['id' => $team], 'state' => ['name' => $status, 'type' => $type],
        'project' => null, 'projectMilestone' => null, 'labels' => ['nodes' => []], ...$fields,
    ]);
}

/**
 * @param  array<string, mixed>  $fields
 */
function linearLabel(string $name, ?string $group = null, ?string $team = null, array $fields = []): string
{
    $id = 'label-'.count(test()->linear['issueLabels']);
    test()->linear['issueLabels'][] = linearItem($id, [
        'name' => $name, 'isGroup' => false, 'parent' => $group === null ? null : ['name' => $group],
        'team' => $team === null ? null : ['id' => $team], ...$fields,
    ]);

    return $id;
}

/**
 * @param  array<string, mixed>  $fields
 */
function linearEpic(string $name, array $fields = [], string $type = 'started', string $id = 'epic'): void
{
    test()->linear['projects'][] = linearItem($id, [
        'name' => $name, 'description' => 'In one line', 'content' => null, 'trashed' => null,
        'status' => ['name' => ucfirst($type), 'type' => $type], 'teams' => ['nodes' => [['id' => 'team']]], ...$fields,
    ]);
}

/**
 * @param  array<string, mixed>  $fields
 */
function linearDocument(string $title, array $fields = []): void
{
    test()->linear['documents'][] = linearItem('doc-'.count(test()->linear['documents']), [
        'title' => $title, 'content' => 'Text', 'trashed' => null, 'team' => ['id' => 'team'],
        'project' => null, 'issue' => null, 'personalUser' => null, ...$fields,
    ]);
}

/**
 * Run the import, and return what it said.
 *
 * @param  array<string, mixed>  $options
 */
function importLinear(int $exitCode = 0, array $options = []): string
{
    $result = Artisan::call('linear:import', $options);
    $output = Artisan::output();
    expect($result)->toBe($exitCode, $output);

    return $output;
}

function imported(string $identifier): Issue
{
    return Issue::query()->identifiedBy($identifier)->with(['status', 'domain', 'labels', 'needs', 'comments', 'epicIssue'])->sole();
}

/**
 * How many rows each table the import writes to has.
 *
 * @return array<string, int>
 */
function rowCounts(): array
{
    return collect(['projects', 'domains', 'labels', 'issues', 'issue_label', 'issue_need', 'comments', 'documents', 'epics', 'milestones', 'epic_issues', 'integrations', 'changes'])
        ->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->count()])->all();
}

const EPIC_DESCRIPTION = <<<'MARKDOWN'
This project follows the [Epic template](<https://linear.app/progravity/document/epic-template-3e4d>). Run it with `/epic-run demo`.

## Outcome

It works.

### In detail

Really.

## Done means

1. See [CB-1](https://linear.app/progravity/issue/CB-1/one).

## Not part of this epic

* Hosting

## Run order

| \# | Issue | What it delivers | Needs |
| -- | -- | -- | -- |
| 1 | [CB-3](https://linear.app/progravity/issue/CB-3/three) | The base \| and more |  |
| 2 | <issue id="cb-1" label="CB-1" href="https://linear.app/progravity/issue/CB-1/one" /> | The page | [CB-3](https://linear.app/progravity/issue/CB-3/three) |
| 3 | [CB-99](https://linear.app/progravity/issue/CB-99/gone) | Nothing |  |

After row 1 it can be seen.

## Not in the run

| Issue | Why |
| -- | -- |
| [CB-4](https://linear.app/progravity/issue/CB-4/four) to [CB-6](https://linear.app/progravity/issue/CB-6/six) | The audits. |

## Run settings

* Repo: `codebearing`
* Branch: `epic/demo`
* Commit message: `CB-22: <issue title>`
* Time cap: 3 hours

## After the run

1. Merge it.
MARKDOWN;

it('makes a team into a project, and its issues keep their numbers, titles and dates', function () {
    linearIssue(1);
    linearIssue(7, ['title' => 'Seven', 'createdAt' => '2026-11-01T23:30:00.900Z', 'updatedAt' => '2026-11-02T01:00:00.000Z']);
    linearIssue(3, ['archivedAt' => '2026-12-20T00:00:00.000Z']);

    importLinear();

    $project = Project::sole();
    expect($project)->name->toBe('CodeBearing')->prefix->toBe('CB')->account_id->toBe($this->account->id)->imported_from->toBe('linear:team:team')
        ->and($project->created_at->toDateTimeString())->toBe('2026-12-04 05:44:06')
        ->and($project->issues()->orderBy('id')->pluck('number')->all())->toBe([1, 3, 7])
        ->and(imported('CB-7'))->title->toBe('Seven')->imported_from->toBe('linear:issue:cb-7')
        ->created_at->toDateTimeString()->toBe('2026-11-01 23:30:00')
        ->updated_at->toDateTimeString()->toBe('2026-11-02 01:00:00');
});

it('numbers later issues on from the highest', function () {
    linearIssue(7);
    importLinear();

    callTool(Integration::factory()->for($this->account)->create(), CreateIssueTool::class, ['project' => 'CB', 'title' => 'New'])->assertOk();

    expect(imported('CB-8')->title)->toBe('New');
});

it('maps a status by its type', function (string $type, string $name, StatusKind $kind) {
    linearIssue(1, type: $type, status: $name);

    importLinear();

    expect(imported('CB-1')->status->kind)->toBe($kind);
})->with([
    ['triage', 'Triage', StatusKind::Backlog],
    ['backlog', 'Later', StatusKind::Backlog],
    ['unstarted', 'Ready', StatusKind::Todo],
    ['started', 'Doing', StatusKind::InProgress],
    ['started', 'In Review', StatusKind::InReview],
    ['completed', 'Shipped', StatusKind::Done],
    ['canceled', 'Dropped', StatusKind::Canceled],
    ['duplicate', 'Duplicate', StatusKind::Canceled],
]);

it('keeps a description, and moves its agent notes', function () {
    linearIssue(1, ['description' => "**Bold** after [CB-2](https://linear.app/progravity/issue/CB-2/two)\n\n+++ Agent notes\n\n* See <https://linear.app/progravity/issue/CB-3/three>\n\n+++"]);

    importLinear();

    expect(imported('CB-1'))->description->toBe('**Bold** after CB-2')->agent_notes->toBe('* See CB-3');
});

it('maps labels, the ready flag and domains', function () {
    $labels = [linearLabel('found'), linearLabel('Bug'), linearLabel('Claude Code'), linearLabel('Work Queue', 'Domain', 'team'), linearLabel('Website', 'Area')];
    linearLabel('Unused');
    linearLabel('Billing', 'Domain', 'team');
    linearLabel('Old', fields: ['archivedAt' => '2026-12-20T00:00:00.000Z']);
    linearLabel('Area', fields: ['isGroup' => true]);
    linearIssue(1, ['labels' => ['nodes' => array_map(fn (string $id) => ['id' => $id], $labels)]]);
    linearIssue(2);
    $before = $this->account->labels()->pluck('id', 'name');

    importLinear();

    $issue = imported('CB-1');
    expect($issue)->is_ready->toBeTrue()->domain->name->toBe('Work Queue')
        ->and($issue->labels->pluck('name')->sort()->values()->all())->toBe(['Bug', 'Found', 'Website'])
        ->and($issue->labels->firstWhere('name', 'Bug')->id)->toBe($before['Bug'])
        ->and($issue->labels->firstWhere('name', 'Website')->group)->toBe('Area')
        ->and($issue->project->domains->pluck('name')->all())->toBe(['Billing', 'Work Queue'])
        ->and($this->account->labels()->pluck('name')->diff($before->keys())->sort()->values()->all())->toBe(['Unused', 'Website'])
        ->and(imported('CB-2'))->is_ready->toBeFalse()->domain->toBeNull();
});

it('gives each project its own domain when they share a label', function () {
    $this->linear['teams'][] = linearItem('other', ['name' => 'Other', 'key' => 'OT']);
    $label = ['labels' => ['nodes' => [['id' => linearLabel('Platform', 'Domain')]]]];
    linearIssue(1, $label);
    linearIssue(1, $label, team: 'other', prefix: 'OT');

    importLinear();

    expect(imported('CB-1')->domain)->name->toBe('Platform')->project_id->toBe(imported('CB-1')->project_id)
        ->and(imported('OT-1')->domain)->name->toBe('Platform')->project_id->toBe(imported('OT-1')->project_id);
});

it('sets the ready flag without the headings, and lists the issue', function () {
    $ready = ['labels' => ['nodes' => [['id' => linearLabel('Claude Code')]]]];
    linearIssue(1, [...$ready, 'description' => READY_DESCRIPTION]);
    linearIssue(2, [...$ready, 'description' => "## Context\n\n## Constraints\n\n## Done when"]);

    $output = importLinear();

    expect(imported('CB-2')->is_ready)->toBeTrue()
        ->and($output)->toContain('Ready issues that lack a required heading (1)', 'CB-2: What should happen, How to check');
});

it('makes “blocked by” within a team into needs', function () {
    $this->linear['teams'][] = linearItem('other', ['name' => 'Other', 'key' => 'OT']);
    foreach ([1, 2, 3] as $number) {
        linearIssue($number);
    }
    linearIssue(1, team: 'other', prefix: 'OT');
    foreach ([['cb-1', 'cb-2', 'blocks'], ['cb-1', 'cb-3', 'related'], ['ot-1', 'cb-3', 'blocks']] as $index => [$issue, $related, $type]) {
        $this->linear['issueRelations'][] = linearItem("relation-{$index}", ['type' => $type, 'issue' => ['id' => $issue], 'relatedIssue' => ['id' => $related]]);
    }

    $output = importLinear();

    expect(imported('CB-2')->needs->pluck('number')->all())->toBe([1])
        ->and(imported('CB-1')->needs)->toBeEmpty()
        ->and(imported('CB-3')->needs)->toBeEmpty()
        ->and($output)->toContain('CB-3 needs OT-1');
});

it('brings comments in oldest first, with their dates', function () {
    linearIssue(1, ['archivedAt' => '2026-12-20T00:00:00.000Z']);
    linearIssue(2);
    foreach ([['Later', '2026-12-10T10:00:00.000Z', 'cb-1'], ['Earlier [CB-9](https://linear.app/p/issue/CB-9/x)', '2026-12-09T10:00:00.000Z', 'cb-1']] as $index => [$body, $time, $issue]) {
        $this->linear['comments'][] = linearItem("comment-{$index}", ['body' => $body, 'createdAt' => $time, 'archivedAt' => '2026-12-20T00:00:00.000Z', 'issue' => ['id' => $issue]]);
    }
    $this->linear['comments'][] = linearItem('deleted', ['body' => 'Deleted', 'archivedAt' => '2026-12-20T00:00:00.000Z', 'issue' => ['id' => 'cb-2']]);
    $this->linear['comments'][] = linearItem('elsewhere', ['body' => 'On a document', 'issue' => null]);

    importLinear();

    expect(imported('CB-1')->comments->map(fn ($comment) => [$comment->body, $comment->created_at->toDateTimeString()])->all())
        ->toBe([['Earlier CB-9', '2026-12-09 10:00:00'], ['Later', '2026-12-10 10:00:00']])
        ->and(imported('CB-2')->comments)->toBeEmpty();
});

it('makes a project into an epic, by the sections of its description', function () {
    linearEpic('Local demo', ['content' => EPIC_DESCRIPTION]);
    $this->linear['projectMilestones'] = [
        linearItem('second', ['name' => 'Advisor', 'description' => 'Ends with [CB-3](https://linear.app/p/issue/CB-3/x)', 'sortOrder' => 2.5, 'project' => ['id' => 'epic']]),
        linearItem('first', ['name' => 'Billing', 'description' => null, 'sortOrder' => 1, 'project' => ['id' => 'epic']]),
    ];
    foreach ([1, 3, 4, 5, 6, 8] as $number) {
        linearIssue($number, ['project' => ['id' => 'epic'], 'projectMilestone' => $number === 3 ? ['id' => 'second'] : null]);
    }

    $output = importLinear();

    $epic = Epic::with(['project', 'milestones', 'runOrder.issue', 'runOrder.milestone', 'leftOut.issue'])->sole();
    expect($epic)->name->toBe('Local demo')->summary->toBe('In one line')->status->toBe(EpicStatus::InProgress)->reference()->toBe('CB/local-demo')
        ->outcome->toBe("It works.\n\n### In detail\n\nReally.\n\n## Run order\n\nAfter row 1 it can be seen.")
        ->done_means->toBe('1. See CB-1.')
        ->not_included->toBe('* Hosting')
        ->after_run->toBe('1. Merge it.')
        ->repository->toBe('codebearing')->branch->toBe('epic/demo')
        ->commit_message_form->toBe('CB-22: <issue title>')->time_cap_hours->toBe(3)
        ->and($epic->milestones->pluck('description', 'name')->all())->toBe(['Billing' => null, 'Advisor' => 'Ends with CB-3'])
        ->and($epic->runOrder->map(fn (EpicIssue $row) => [$row->position, $row->issue->number, $row->delivers, $row->milestone?->name])->all())
        ->toBe([[1, 3, 'The base | and more', 'Advisor'], [2, 1, 'The page', null]])
        ->and($epic->leftOut->map(fn (EpicIssue $row) => [$row->issue->number, $row->left_out_reason])->all())
        ->toBe([[4, 'The audits.'], [5, 'The audits.'], [6, 'The audits.'], [8, 'Not in the run order in Linear.']])
        ->and($output)->toContain('CB-99 does not exist in Linear', 'After row 1 it can be seen.', 'Epic Local demo of CB: CB-8')
        ->not->toContain('did not parse');
});

it('ends the outcome with the text that has no field, under its headings', function () {
    linearEpic('Advisor', ['content' => "> Merged\n\n## Outcome\n\nIt works\n\n## Decided\n\n* Monthly only\n\n### Why\n\nSimpler\n\n## Run settings\n\n* Branch: `epic/advisor`\n* Time cap: soon\n* Ask first\n\n## Done means\n\nAll of it"]);

    $output = importLinear();

    expect(Epic::sole())->done_means->toBe('All of it')->branch->toBe('epic/advisor')->time_cap_hours->toBeNull()
        ->outcome->toBe("It works\n\n> Merged\n\n## Decided\n\n* Monthly only\n\n### Why\n\nSimpler\n\n## Run settings\n\n* Time cap: soon\n* Ask first")
        ->and($output)->toContain('added to the end of its outcome (3)');
});

it('imports only the teams it is given, and the others later', function () {
    foreach (['Other' => 'OT', 'Third' => 'TH'] as $name => $key) {
        $this->linear['teams'][] = linearItem($name, ['name' => $name, 'key' => $key]);
        linearIssue(1, ['labels' => ['nodes' => [['id' => linearLabel("For {$name}")]]]], team: $name, prefix: $key);
        linearDocument("Notes of {$name}", ['team' => ['id' => $name]]);
    }
    linearIssue(1);

    $output = importLinear(options: ['--only' => ['cb, OT']]);

    expect(Project::orderBy('prefix')->pluck('prefix')->all())->toBe(['CB', 'OT'])
        ->and($this->account->labels()->where('name', 'like', 'For%')->pluck('name')->all())->toBe(['For Other'])
        ->and(Document::pluck('title')->all())->toBe(['Notes of Other'])
        ->and($output)->not->toContain('TH', 'cannot read');

    importLinear(options: ['--only' => ['OT', 'TH']]);

    expect(Project::orderBy('prefix')->pluck('prefix')->all())->toBe(['CB', 'OT', 'TH'])
        ->and(imported('TH-1')->labels->pluck('name')->all())->toBe(['For Third']);
});

it('refuses a team there is not', function (string $only, string $message) {
    expect(importLinear(1, ['--only' => [$only]]))->toContain($message);

    $this->assertDatabaseEmpty('projects');
})->with([
    ['CB,XX', 'Linear has no team XX. It has: CB.'],
    ['', 'Give --only the keys of the teams to import'],
]);

it('maps the status of an epic by its type', function (string $type, EpicStatus $status) {
    linearEpic('Demo', type: $type);

    importLinear();

    expect(Epic::sole()->status)->toBe($status);
})->with([
    ['backlog', EpicStatus::Planned], ['planned', EpicStatus::Planned], ['paused', EpicStatus::Planned],
    ['started', EpicStatus::InProgress], ['completed', EpicStatus::Completed], ['canceled', EpicStatus::Canceled],
]);

it('puts a description without sections in the outcome, and the issues in the run order by number', function () {
    linearEpic('Pre-launch', ['content' => "What has to be true.\n\n## Notes\n\nMore", 'description' => '']);
    foreach ([5, 2] as $number) {
        linearIssue($number, ['project' => ['id' => 'epic']]);
    }

    $output = importLinear();

    $epic = Epic::with('runOrder.issue')->sole();
    expect($epic)->outcome->toBe("What has to be true.\n\n## Notes\n\nMore")->summary->toBe('Pre-launch')
        ->and($epic->runOrder->map(fn (EpicIssue $row) => $row->issue->number)->all())->toBe([2, 5])
        ->and($output)->toContain('Epics whose description did not parse (1)', 'Epic Pre-launch of CB: it has none of the template’s sections');
});

it('imports the issues of the project Backlog with no epic', function () {
    linearEpic('Backlog');
    linearIssue(1, ['project' => ['id' => 'epic']]);

    importLinear();

    $this->assertDatabaseEmpty('epics');
    expect(imported('CB-1')->epicIssue)->toBeNull();
});

it('makes the updates of a project into one document, oldest first', function () {
    linearEpic('Local demo');
    foreach ([['Second', 'offTrack', '2026-12-15T08:00:00.000Z'], ['First', 'atRisk', '2026-12-14T03:12:00.000Z'], ['Third', 'onTrack', '2026-12-16T08:00:00.000Z']] as $index => [$body, $health, $time]) {
        $this->linear['projectUpdates'][] = linearItem("update-{$index}", ['body' => $body, 'health' => $health, 'createdAt' => $time, 'updatedAt' => $time, 'project' => ['id' => 'epic']]);
    }

    importLinear();

    expect(Document::sole())->title->toBe('Run reports from Linear: Local demo')->project_id->toBe(Project::sole()->id)
        ->body->toBe("## Dec 14, 2026, 03:12 UTC: At risk\n\nFirst\n\n## Dec 15, 2026, 08:00 UTC: Off track\n\nSecond\n\n## Dec 16, 2026, 08:00 UTC: On track\n\nThird")
        ->created_at->toDateTimeString()->toBe('2026-12-14 03:12:00')->updated_at->toDateTimeString()->toBe('2026-12-16 08:00:00');
});

it('brings documents in, except the templates, the follow-ups and private ones', function () {
    linearEpic('Local demo');
    linearDocument('Decisions', ['content' => 'See [CB-2](https://linear.app/p/issue/CB-2/x)']);
    linearDocument('Spec', ['team' => null, 'project' => ['id' => 'epic']]);
    linearDocument('Workspace notes', ['team' => null]);
    linearDocument('Private', ['team' => null, 'personalUser' => ['id' => 'me']]);
    linearDocument('Gone', ['trashed' => true]);
    foreach (['Issue template', 'Epic template', 'Follow-ups'] as $title) {
        linearDocument($title);
    }

    $output = importLinear();

    $project = Project::sole();
    expect(Document::orderBy('id')->get()->map(fn (Document $document) => [$document->title, $document->project_id, $document->body])->all())
        ->toEqualCanonicalizing([['Decisions', $project->id, 'See CB-2'], ['Spec', $project->id, 'Text'], ['Workspace notes', null, 'Text']])
        ->and($output)->toContain('Document “Private”, which is private');
});

it('writes everything as one integration, which is off, with one line of history each', function () {
    linearEpic('Demo');
    $this->linear['projectMilestones'][] = linearItem('milestone', ['name' => 'First', 'description' => null, 'sortOrder' => 1, 'project' => ['id' => 'epic']]);
    linearIssue(1, ['project' => ['id' => 'epic'], 'labels' => ['nodes' => [['id' => linearLabel('New')], ['id' => linearLabel('Pages', 'Domain')]]]]);
    $this->linear['comments'][] = linearItem('comment', ['body' => 'Hello', 'issue' => ['id' => 'cb-1']]);
    linearDocument('Decisions');
    $before = Change::count();

    importLinear();

    $author = Integration::sole();
    expect($author)->name->toBe('Linear import')->is_active->toBeFalse()->account_id->toBe($this->account->id)
        ->and(Issue::sole()->author->is($author))->toBeTrue()
        ->and(Issue::sole()->comments->sole()->author->is($author))->toBeTrue()
        ->and(Epic::sole()->author->is($author))->toBeTrue()
        ->and(Document::sole()->author->is($author))->toBeTrue();

    $changes = Change::query()->with('author')->orderBy('id')->skip($before)->take(100)->get();
    expect($changes->every(fn (Change $change) => $change->author->is($author)))->toBeTrue()
        ->and($changes->map(fn (Change $change) => [$change->subject_type, $change->what])->all())->toEqualCanonicalizing([
            ['integration', 'added the integration for the import from Linear, switched off'],
            ['account', 'imported the label “New” from Linear'],
            ['project', 'imported the project from Linear'],
            ['project', 'imported the domain “Pages” from Linear'],
            ['issue', 'imported the issue from Linear'],
            ['issue', 'imported a comment from Linear'],
            ['epic', 'imported the epic from Linear'],
            ['epic', 'imported the milestone “First” from Linear'],
            ['document', 'imported the document from Linear'],
        ]);
});

it('changes nothing the second time, and says so', function () {
    linearEpic('Demo');
    linearIssue(1, ['project' => ['id' => 'epic'], 'labels' => ['nodes' => [['id' => linearLabel('New')]]]]);
    linearDocument('Workspace notes', ['team' => null]);
    importLinear();
    $before = rowCounts();
    linearIssue(2);

    $output = importLinear();

    expect(rowCounts())->toBe($before)
        ->and($output)->toContain('CB: already imported. Linear has 1 issue added since, which is not copied.', 'Nothing was changed.');
});

it('leaves a project that already exists alone, and imports the others', function () {
    $project = Project::factory()->for($this->account)->create(['prefix' => 'CB', 'name' => 'Mine']);
    $this->linear['teams'][] = linearItem('other', ['name' => 'Other', 'key' => 'OT']);
    linearIssue(1);
    linearIssue(1, team: 'other', prefix: 'OT');
    linearDocument('Decisions');

    $output = importLinear();

    expect($project->fresh())->name->toBe('Mine')->imported_from->toBeNull()
        ->and($project->issues()->count())->toBe(0)
        ->and($project->documents()->count())->toBe(0)
        ->and(imported('OT-1')->title)->toBe('Issue 1')
        ->and($output)->toContain('CB: the project Mine already exists');
});

it('writes nothing in a dry run, and reports what it would do', function () {
    linearEpic('Demo');
    linearIssue(1, ['project' => ['id' => 'epic'], 'description' => '![image.png](https://uploads.linear.app/a/b)']);
    linearIssue(2);
    linearIssue(3, ['trashed' => true]);
    linearIssue(7);
    $this->linear['comments'][] = linearItem('comment', ['body' => '[log.txt](https://uploads.linear.app/c/d)', 'issue' => ['id' => 'cb-2']]);
    $this->linear['attachments'][] = linearItem('attachment', ['issue' => ['id' => 'cb-7']]);
    linearLabel('New');
    $before = rowCounts();

    $output = importLinear(options: ['--dry-run' => true]);

    expect(rowCounts())->toBe($before)
        ->and($output)->toMatch('/CodeBearing \(CB\)\s*\|\s*1\s*\|\s*1\s*\|\s*3\s*\|\s*1\s*\|\s*0\s*\|\s*0\s*\|/')
        ->toContain(
            '1 new labels', 'CB has no 4 to 6', 'CB has 3 in Linear’s trash',
            'CB-1: in its description', 'CB-2: in a comment', 'CB-7: as an attachment', 'Nothing was written.',
        );
});

it('stops before writing when the database would refuse a row, and names each', function () {
    $this->linear['teams'][] = linearItem('long', ['name' => 'Long', 'key' => 'TOOLONG']);
    linearIssue(1, ['title' => str_repeat('a', 256)]);
    linearIssue(2, type: 'someday', status: 'Someday');
    linearIssue(3);
    linearIssue(4);
    linearIssue(4, ['id' => 'again']);
    $this->linear['issueRelations'][] = linearItem('relation', ['type' => 'blocks', 'issue' => ['id' => 'cb-3'], 'relatedIssue' => ['id' => 'cb-3']]);
    linearEpic('Work queue');
    linearEpic('Work: queue', id: 'same');
    linearEpic('Odd', ['content' => "## Run order\n\n| Issue | What it delivers |\n| -- | -- |\n| CB-3 | ".str_repeat('b', 256).' |'], 'someday', 'odd');
    $this->linear['issues'][2]['project'] = ['id' => 'odd'];
    linearLabel(str_repeat('c', 51));
    $before = rowCounts();

    $output = importLinear(1);

    expect(rowCounts())->toBe($before)->and($output)->toContain(
        'its key TOOLONG must be 2 to 5 capital letters',
        'CB-1: its title has 256 characters, and 255 fit.',
        'CB-2: the status “Someday” is of the type someday',
        'CB-3 is blocked by itself.',
        'Several issues are numbered CB-4.',
        '2 epics would be called CB/work-queue.',
        'Epic Odd of CB, CB-3: its what it delivers has 256 characters',
        'Epic Odd of CB: its status “Someday”',
        'its name has 51 characters, and 50 fit.',
    );
});

it('lists what does not fit the way the app works', function () {
    linearEpic('Demo');
    $types = ['labels' => ['nodes' => [['id' => linearLabel('Bug')], ['id' => linearLabel('Feature')]]]];
    linearIssue(1, [...$types, 'project' => ['id' => 'epic']]);
    linearIssue(2, ['project' => ['id' => 'epic']]);
    foreach ([['cb-1', 'cb-2'], ['cb-2', 'cb-1']] as $index => [$issue, $related]) {
        $this->linear['issueRelations'][] = linearItem("relation-{$index}", ['type' => 'blocks', 'issue' => ['id' => $issue], 'relatedIssue' => ['id' => $related]]);
    }

    expect(importLinear())->toContain(
        'CB-1: bug, feature', 'Issues that need each other in a circle, so none can start (2)', 'Epic Demo of CB: CB-1 needs CB-2',
    );
});

it('asks which account when there are several', function () {
    $other = owner()->currentAccount;

    expect(importLinear(1))->toContain($this->account->public_id, $other->public_id);
    Http::assertNothingSent();

    importLinear(options: ['--account' => $other->public_id]);
    expect(Project::sole()->account_id)->toBe($other->id)
        ->and(importLinear(1, ['--account' => 'account_none']))->toContain('There is no account with the public ID account_none.');
});

it('sends the key, and does not show it', function () {
    expect(importLinear())->not->toContain(LINEAR_KEY);

    Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', LINEAR_KEY));
});

it('says when Linear refuses, and when there is no key', function () {
    Http::swap(new Factory);
    Http::preventStrayRequests();
    Http::fake(['api.linear.app/graphql' => Http::response(['errors' => [['message' => 'Bad key '.LINEAR_KEY]]], 400)]);

    expect(importLinear(1))->toContain('Linear refused to give its teams (400). Bad key …')->not->toContain(LINEAR_KEY);

    config(['services.linear.key' => null]);
    expect(importLinear(1))->toContain('Set LINEAR_API_KEY in .env first.');
    expect(Account::sole()->projects()->count())->toBe(0);
});
