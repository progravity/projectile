<?php

use App\Actions\Issues\AddIssueNeed;
use App\Actions\Issues\RemoveIssueNeed;
use App\Models\Issue;
use App\Models\Project;
use Illuminate\Validation\ValidationException;

it('records an issue that another needs, once', function () {
    $project = Project::factory()->create();
    [$first, $second] = Issue::factory()->count(2)->for($project)->create();

    app(AddIssueNeed::class)->handle($second, $first->identifier());
    app(AddIssueNeed::class)->handle($second, $first->identifier());

    expect($second->needs()->pluck('number')->all())->toBe([1])
        ->and($first->needs()->count())->toBe(0);
});

it('rejects an issue of another project in the same account', function () {
    $project = Project::factory()->create();
    $issue = Issue::factory()->for($project)->create();
    $other = Issue::factory()->for(Project::factory()->for($project->account))->create();

    expect(fn () => app(AddIssueNeed::class)->handle($issue, $other->identifier()))
        ->toThrow(ValidationException::class, 'There is no such issue in this project.');
});

it('rejects an issue needing itself', function () {
    $issue = Issue::factory()->create();

    expect(fn () => app(AddIssueNeed::class)->handle($issue, $issue->identifier()))
        ->toThrow(ValidationException::class, 'An issue cannot need itself.');
});

it('rejects a loop, however long', function (int $length) {
    $project = Project::factory()->create(['prefix' => 'CB']);
    $issues = Issue::factory()->count($length)->for($project)->create();
    $add = app(AddIssueNeed::class);
    $issues->sliding(2)->each(fn ($pair) => $add->handle($pair->first(), $pair->last()->identifier()));

    expect(fn () => $add->handle($issues->last(), 'CB-1'))
        ->toThrow(ValidationException::class, "CB-1 already needs CB-{$length}, directly or through other issues.");
    expect($issues->last()->needs()->count())->toBe(0);
})->with(['two issues' => 2, 'four issues' => 4]);

it('allows two issues to need the same one', function () {
    $project = Project::factory()->create();
    [$base, $left, $right, $top] = Issue::factory()->count(4)->for($project)->create();
    $add = app(AddIssueNeed::class);
    $add->handle($left, $base->identifier());
    $add->handle($right, $base->identifier());
    $add->handle($top, $left->identifier());

    $add->handle($top, $right->identifier());

    expect($top->needs()->count())->toBe(2);
});

it('removes a need', function () {
    $project = Project::factory()->create();
    [$first, $second] = Issue::factory()->count(2)->for($project)->create();
    app(AddIssueNeed::class)->handle($second, $first->identifier());

    app(RemoveIssueNeed::class)->handle($second, $first->identifier());

    expect($second->needs()->count())->toBe(0);
});
