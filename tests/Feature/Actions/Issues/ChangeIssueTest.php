<?php

use App\Actions\Issues\ChangeIssueStatus;
use App\Actions\Issues\SetIssueDomain;
use App\Actions\Issues\SetIssueReady;
use App\Actions\Issues\UpdateIssue;
use App\Enums\StatusKind;
use App\Models\Domain;
use App\Models\Issue;
use Illuminate\Validation\ValidationException;

it('changes only the given written parts', function () {
    $issue = Issue::factory()->create(['title' => 'Title', 'description' => 'Text']);

    app(UpdateIssue::class)->handle($issue, ['agent_notes' => '- A hint']);

    expect($issue->fresh())->title->toBe('Title')->description->toBe('Text')->agent_notes->toBe('- A hint');
});

it('does not let a title be emptied', function () {
    $issue = Issue::factory()->create(['title' => 'Title']);

    expect(fn () => app(UpdateIssue::class)->handle($issue, ['title' => ' ']))
        ->toThrow(ValidationException::class, 'The title field is required.');
});

it('ignores fields that have an action of their own', function () {
    $issue = Issue::factory()->create();

    app(UpdateIssue::class)->handle($issue, ['title' => 'New', 'is_ready' => true, 'number' => 99]);

    expect($issue->fresh())->title->toBe('New')->is_ready->toBeFalse()->number->toBe(1);
});

it('moves an issue to a status, including canceled', function (StatusKind $kind) {
    $issue = Issue::factory()->create();

    app(ChangeIssueStatus::class)->handle($issue, $kind);

    expect($issue->fresh()->status)->kind->toBe($kind)->account_id->toBe($issue->account_id);
})->with(StatusKind::cases());

it('marks an issue ready and not ready', function () {
    $issue = Issue::factory()->create(['description' => READY_DESCRIPTION]);

    app(SetIssueReady::class)->handle($issue, true);
    expect($issue->fresh()->is_ready)->toBeTrue();

    app(SetIssueReady::class)->handle($issue, false);
    expect($issue->fresh()->is_ready)->toBeFalse();
});

it('gives an issue a domain of its project, or none', function () {
    $domain = Domain::factory()->create();
    $issue = Issue::factory()->for($domain->project)->create();

    app(SetIssueDomain::class)->handle($issue, $domain->public_id);
    expect($issue->fresh()->domain_id)->toBe($domain->id);

    app(SetIssueDomain::class)->handle($issue, null);
    expect($issue->fresh()->domain_id)->toBeNull();
});

it('rejects a domain of another project', function () {
    $issue = Issue::factory()->create();
    $domain = Domain::factory()->create();

    expect(fn () => app(SetIssueDomain::class)->handle($issue, $domain->public_id))
        ->toThrow(ValidationException::class, "Choose one of the project's domains.");
    expect($issue->fresh()->domain_id)->toBeNull();
});
