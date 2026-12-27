<?php

use App\Actions\Issues\ChangeIssueLabels;
use App\Models\Issue;
use App\Models\Label;
use Illuminate\Validation\ValidationException;

/**
 * An issue with these of its account's default labels.
 */
function issueLabeled(string ...$names): Issue
{
    $issue = Issue::factory()->create();
    $issue->labels()->attach($issue->account->labels()->whereIn('name', $names)->get());

    return $issue;
}

it('adds and removes labels, and keeps the others', function (array $add, array $remove, array $expected) {
    $issue = issueLabeled('Found', 'Bug');
    $ids = $issue->account->labels()->pluck('public_id', 'name');

    app(ChangeIssueLabels::class)->handle($issue, $ids->only($add)->values()->all(), $ids->only($remove)->values()->all());

    expect($issue->labels()->pluck('name')->all())->toEqualCanonicalizing($expected);
})->with([
    'adds one without a group' => [['Manual'], [], ['Found', 'Bug', 'Manual']],
    'adds one it has' => [['Bug'], [], ['Found', 'Bug']],
    'replaces the one from the same group' => [['Feature'], [], ['Found', 'Feature']],
    'removes one' => [[], ['Found'], ['Bug']],
    'removes one it does not have' => [[], ['Manual'], ['Found', 'Bug']],
    'adds and removes at once' => [['Manual'], ['Found'], ['Bug', 'Manual']],
]);

it('rejects adding two labels from one group and keeps the ones it had', function () {
    $issue = issueLabeled('Found', 'Bug');
    $ids = $issue->account->labels()->pluck('public_id', 'name');

    expect(fn () => app(ChangeIssueLabels::class)->handle($issue, [$ids['Feature'], $ids['Idea']], []))
        ->toThrow(ValidationException::class, 'An issue can have only one Type label.');
    expect($issue->labels()->pluck('name')->all())->toEqualCanonicalizing(['Found', 'Bug']);
});

it('rejects a label of another account', function (bool $adds) {
    $issue = issueLabeled('Found');
    $other = [Label::factory()->create()->public_id];

    expect(fn () => app(ChangeIssueLabels::class)->handle($issue, $adds ? $other : [], $adds ? [] : $other))
        ->toThrow(ValidationException::class, "Choose from the account's labels.");
    expect($issue->labels()->pluck('name')->all())->toBe(['Found']);
})->with(['to add' => true, 'to remove' => false]);
