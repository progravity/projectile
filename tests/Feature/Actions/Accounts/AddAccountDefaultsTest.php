<?php

use App\Actions\Accounts\AddAccountDefaults;
use App\Enums\StatusKind;
use App\Models\User;

it('gives a new account its statuses, each with a kind, in workflow order', function () {
    $account = User::factory()->withAccount()->create()->ownedAccounts()->sole();

    expect($account->statuses->map(fn ($status) => [$status->kind, $status->name])->all())->toBe([
        [StatusKind::Backlog, 'Backlog'],
        [StatusKind::Todo, 'Todo'],
        [StatusKind::InProgress, 'In Progress'],
        [StatusKind::InReview, 'In Review'],
        [StatusKind::Done, 'Done'],
        [StatusKind::Canceled, 'Canceled'],
    ]);
});

it('gives a new account its labels and their groups', function () {
    $account = User::factory()->withAccount()->create()->ownedAccounts()->sole();

    expect($account->labels->pluck('group', 'name')->all())->toBe([
        'Found' => null,
        'Manual' => null,
        'Bug' => 'Type',
        'Feature' => 'Type',
        'Improvement' => 'Type',
        'Idea' => 'Type',
    ]);
});

it('leaves what an account already has as it is', function () {
    $account = User::factory()->withAccount()->create()->ownedAccounts()->sole();
    $account->statuses()->where('kind', StatusKind::Todo)->sole()->update(['name' => 'Next']);

    app(AddAccountDefaults::class)->handle($account);

    expect($account->statuses()->count())->toBe(6)
        ->and($account->labels()->count())->toBe(6)
        ->and($account->statuses()->where('kind', StatusKind::Todo)->sole()->name)->toBe('Next');
});

it('gives a new account an issue template with its required headings', function () {
    $account = User::factory()->withAccount()->create()->ownedAccounts()->sole();

    expect($account->issue_headings)->toBe(['Context', 'What should happen', 'Constraints', 'Done when', 'How to check'])
        ->and($account->issue_template)->toBe("## Context\n\n## What should happen\n\n## Constraints\n\n## Done when\n\n## How to check\n");
});

it('leaves a template that has been changed as it is', function () {
    $account = User::factory()->withAccount()->create()->ownedAccounts()->sole();
    $account->forceFill(['issue_headings' => [], 'issue_template' => null])->save();

    app(AddAccountDefaults::class)->handle($account);

    expect($account->fresh())->issue_headings->toBe([])->issue_template->toBeNull();
});
