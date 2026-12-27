<?php

use App\Enums\StatusKind;
use App\Models\User;

it('refuses to change the kind of a status', function () {
    $status = User::factory()->withAccount()->create()->ownedAccounts()->sole()->statuses()->firstOrFail();

    expect(fn () => $status->update(['kind' => StatusKind::Done]))->toThrow(LogicException::class);
    expect($status->fresh()->kind)->toBe(StatusKind::Backlog);
});

it('refuses to delete a status', function () {
    $status = User::factory()->withAccount()->create()->ownedAccounts()->sole()->statuses()->firstOrFail();

    expect(fn () => $status->delete())->toThrow(LogicException::class);
    $this->assertModelExists($status);
});
