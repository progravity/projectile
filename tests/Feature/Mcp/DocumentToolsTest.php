<?php

use App\Mcp\Tools\CreateDocumentTool;
use App\Mcp\Tools\EditTextTool;
use App\Mcp\Tools\GetDocumentTool;
use App\Mcp\Tools\ListDocumentsTool;
use App\Mcp\Tools\UpdateDocumentTool;
use App\Models\Document;
use App\Models\Epic;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\Project;

beforeEach(function () {
    $this->integration = Integration::factory()->create(['name' => 'My Claude']);
    $this->account = $this->integration->account;
    $this->project = Project::factory()->for($this->account)->create(['prefix' => 'CB', 'description' => 'One. Two.']);
});

it('lists documents without their bodies', function () {
    $own = Document::factory()->for($this->account)->create(['title' => 'A', 'body' => 'Not sent', 'project_id' => null]);
    $projects = Document::factory()->for($this->account)->for($this->project)->create(['title' => 'B']);

    $list = fn (array $filter) => readTool($this->integration, ListDocumentsTool::class, $filter)['documents'];

    expect($list([]))->toBe([['id' => $own->public_id, 'title' => 'A'], ['id' => $projects->public_id, 'title' => 'B', 'project' => 'CB']])
        ->and(array_column($list(['project' => 'CB']), 'title'))->toBe(['B'])
        ->and(array_column($list(['account_only' => true]), 'title'))->toBe(['A']);
});

it('creates a document for a project or the account, and gets it', function () {
    callTool($this->integration, CreateDocumentTool::class, ['title' => 'Decisions', 'body' => '# One', 'project' => 'CB'])->assertOk();
    callTool($this->integration, CreateDocumentTool::class, ['title' => 'Shared'])->assertOk();
    [$decisions, $shared] = $this->account->documents()->orderBy('id')->get();

    expect($shared->project_id)->toBeNull()
        ->and(readTool($this->integration, GetDocumentTool::class, ['document' => $decisions->public_id]))
        ->toMatchArray(['title' => 'Decisions', 'project' => 'CB', 'author' => 'My Claude', 'body' => '# One']);
});

it('changes a document', function () {
    $document = Document::factory()->for($this->account)->create(['title' => 'Old', 'body' => 'Kept']);

    callTool($this->integration, UpdateDocumentTool::class, ['document' => $document->public_id, 'title' => 'New'])
        ->assertOk()->assertSee("{$document->public_id}: changed the title from “Old” to “New”.");

    expect($document->fresh())->title->toBe('New')->body->toBe('Kept');
});

it('refuses a document there is not, or without a title', function () {
    $document = Document::factory()->for($this->account)->create();

    callTool($this->integration, GetDocumentTool::class, ['document' => 'doc_x'])
        ->assertHasErrors(['There is no document doc_x. list_documents shows their IDs.']);
    callTool($this->integration, UpdateDocumentTool::class, ['document' => $document->public_id, 'title' => ' '])
        ->assertHasErrors(['The title field is required.']);
    callTool($this->integration, CreateDocumentTool::class, ['title' => ' '])->assertHasErrors(['The title field is required.']);
});

it('changes part of each long text', function (string $on, string $part, Closure $record) {
    $record = $record($this->project);
    $record->update([$part => 'One. Two.']);

    callTool($this->integration, EditTextTool::class, [
        'on' => $on === '' ? $record->public_id : $on, 'part' => $part, 'action' => 'replace', 'passage' => 'Two', 'text' => '2',
    ])->assertOk();

    expect($record->fresh()->{$part})->toBe('One. 2.');
})->with([
    'an issue\'s description' => ['CB-1', 'description', fn (Project $project) => Issue::factory()->for($project)->create()],
    'an issue\'s agent notes' => ['CB-1', 'agent_notes', fn (Project $project) => Issue::factory()->for($project)->create()],
    'an epic\'s outcome' => ['CB/booking', 'outcome', fn (Project $project) => Epic::factory()->for($project)->create(['name' => 'Booking'])],
    'an epic\'s last part' => ['CB/booking', 'after_run', fn (Project $project) => Epic::factory()->for($project)->create(['name' => 'Booking'])],
    'a project\'s description' => ['CB', 'description', fn (Project $project) => $project],
    'a document\'s body' => ['', 'body', fn (Project $project) => Document::factory()->for($project->account)->create()],
]);

it('replaces, deletes, inserts and appends', function (?string $before, array $edit, string $after) {
    $issue = Issue::factory()->for($this->project)->create(['description' => $before]);

    callTool($this->integration, EditTextTool::class, ['on' => 'CB-1', 'part' => 'description', ...$edit])
        ->assertOk()->assertSee('CB-1: changed the description.');

    expect($issue->fresh()->description)->toBe($after);
})->with([
    'replace' => ["## A\n\nOne", ['action' => 'replace', 'passage' => "A\n\nOne", 'text' => 'B $1 \\0'], '## B $1 \\0'],
    'delete' => ['One. Two.', ['action' => 'replace', 'passage' => ' Two.', 'text' => ''], 'One.'],
    'insert' => ["- One\n- Three", ['action' => 'insert_after', 'passage' => '- One', 'text' => "\n- Two"], "- One\n- Two\n- Three"],
    'append' => ["One\n", ['action' => 'append', 'text' => 'Two'], "One\n\nTwo"],
    'append to nothing' => [null, ['action' => 'append', 'text' => 'One'], 'One'],
]);

it('refuses an edit it cannot place', function (array $edit, string $message) {
    $issue = Issue::factory()->for($this->project)->create(['description' => 'One and one']);

    callTool($this->integration, EditTextTool::class, ['on' => 'CB-1', 'part' => 'description', 'action' => 'replace', 'text' => 'X', ...$edit])
        ->assertHasErrors([$message]);

    expect($issue->fresh()->description)->toBe('One and one');
})->with([
    'a passage that is not there' => [['passage' => 'two'], 'That passage is not in the text. Read it again and copy the passage exactly.'],
    'a passage that is there twice' => [['passage' => 'ne'], 'That passage occurs 2 times. Give a longer one that occurs once.'],
    'no passage' => [[], 'Give the passage, copied exactly.'],
    'a passage to append after' => [['action' => 'append', 'passage' => 'One'], 'append takes no passage. Use insert_after'],
    'a part it does not have' => [['part' => 'body', 'passage' => 'One'], 'CB-1 has no body. It has: description, agent_notes.'],
    'no such record' => [['on' => 'CB-9', 'passage' => 'One'], 'There is no issue CB-9.'],
]);

it('features a document of a project, and not one of the account', function () {
    callTool($this->integration, CreateDocumentTool::class, ['title' => 'Plan', 'project' => 'CB', 'featured' => true])->assertOk();
    $plan = Document::sole();
    expect(readTool($this->integration, GetDocumentTool::class, ['document' => $plan->public_id])['featured'])->toBeTrue();

    callTool($this->integration, UpdateDocumentTool::class, ['document' => $plan->public_id, 'featured' => false])
        ->assertOk()->assertSee('took it off the project’s home page');
    expect($plan->fresh()->is_featured)->toBeFalse();

    callTool($this->integration, CreateDocumentTool::class, ['title' => 'Shared', 'featured' => true])
        ->assertHasErrors(['Only a document in a project can be featured.']);
    expect(Document::count())->toBe(1);
});
