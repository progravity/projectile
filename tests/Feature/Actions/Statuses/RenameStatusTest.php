<?php

use App\Actions\Statuses\RenameStatus;
use App\Enums\StatusKind;
use App\Models\User;
use Illuminate\Validation\ValidationException;

it('changes the name of a status and not its kind', function () {
    $status = User::factory()->withAccount()->create()->ownedAccounts()->sole()->statuses()->where('kind', StatusKind::Todo)->sole();

    app(RenameStatus::class)->handle($status, ['name' => 'Up next', 'kind' => 'done']);

    expect($status->fresh())->name->toBe('Up next')->kind->toBe(StatusKind::Todo);
});

it('rejects an unusable name', function (string $name, string $message) {
    $status = User::factory()->withAccount()->create()->ownedAccounts()->sole()->statuses()->where('kind', StatusKind::Todo)->sole();

    expect(fn () => app(RenameStatus::class)->handle($status, ['name' => $name]))
        ->toThrow(ValidationException::class, $message);
})->with([
    'empty' => ['', 'The name field is required.'],
    'used by another status' => ['Done', 'The name has already been taken.'],
]);
