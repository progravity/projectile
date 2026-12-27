<?php

use App\Actions\Labels\CreateLabel;
use App\Models\User;
use Illuminate\Validation\ValidationException;

it('adds a label with no group', function () {
    $account = User::factory()->withAccount()->create()->ownedAccounts()->sole();

    app(CreateLabel::class)->handle($account, ['name' => 'Urgent', 'group' => '']);

    expect($account->labels()->where('name', 'Urgent')->sole()->group)->toBeNull();
});

it('joins an existing group whatever the case', function () {
    $account = User::factory()->withAccount()->create()->ownedAccounts()->sole();

    $label = app(CreateLabel::class)->handle($account, ['name' => 'Chore', 'group' => 'type']);

    expect($label->fresh()->group)->toBe('Type');
});

it('rejects a name the account already uses', function () {
    $account = User::factory()->withAccount()->create()->ownedAccounts()->sole();

    expect(fn () => app(CreateLabel::class)->handle($account, ['name' => 'Bug']))
        ->toThrow(ValidationException::class, 'The name has already been taken.');
});
