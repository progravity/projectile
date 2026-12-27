<?php

use App\Actions\Issues\SetIssueLabels;
use App\Models\Issue;
use App\Models\Label;
use Illuminate\Validation\ValidationException;

it('replaces the labels of an issue', function () {
    $issue = Issue::factory()->create();
    $ids = $issue->account->labels()->pluck('public_id', 'name');

    app(SetIssueLabels::class)->handle($issue, [$ids['Bug']]);
    app(SetIssueLabels::class)->handle($issue, [$ids['Found'], $ids['Manual'], $ids['Idea']]);

    expect($issue->labels()->pluck('name')->all())->toBe(['Found', 'Manual', 'Idea']);
});

it('rejects two labels from one group and keeps the ones it had', function () {
    $issue = Issue::factory()->create();
    $ids = $issue->account->labels()->pluck('public_id', 'name');
    app(SetIssueLabels::class)->handle($issue, [$ids['Found']]);

    expect(fn () => app(SetIssueLabels::class)->handle($issue, [$ids['Bug'], $ids['Feature']]))
        ->toThrow(ValidationException::class, 'An issue can have only one Type label.');
    expect($issue->labels()->pluck('name')->all())->toBe(['Found']);
});

it('rejects a label of another account', function () {
    $issue = Issue::factory()->create();
    $label = Label::factory()->create();

    expect(fn () => app(SetIssueLabels::class)->handle($issue, [$label->public_id]))
        ->toThrow(ValidationException::class, "Choose from the account's labels.");
    expect($issue->labels()->count())->toBe(0);
});
