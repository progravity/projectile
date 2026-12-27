<?php

use App\Models\User;
use JamesGifford\Auth\SystemRole;

test('what each role may do', function (string $role, bool $contribute, bool $manage) {
    $account = User::factory()->withAccount()->create()->ownedAccounts()->sole();
    $user = $role === SystemRole::OWNER
        ? $account->owner
        : User::factory()->memberOf($account, $role)->create();

    expect($user->can('contribute', $account))->toBe($contribute)
        ->and($user->can('manage', $account))->toBe($manage);
})->with([
    'owner' => [SystemRole::OWNER, true, true],
    'admin' => [SystemRole::ADMIN, true, true],
    'member' => [SystemRole::MEMBER, true, false],
    'viewer' => [SystemRole::VIEWER, false, false],
]);

test('someone outside the account may do nothing', function () {
    $account = User::factory()->withAccount()->create()->ownedAccounts()->sole();
    $user = User::factory()->withAccount()->create();

    expect($user->can('contribute', $account))->toBeFalse()
        ->and($user->can('manage', $account))->toBeFalse();
});
