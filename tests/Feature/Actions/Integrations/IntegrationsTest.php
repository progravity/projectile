<?php

use App\Actions\Integrations\CreateIntegration;
use App\Actions\Integrations\RenameIntegration;
use App\Models\Integration;
use App\Models\User;
use Illuminate\Validation\ValidationException;

it('adds an integration that is on, with a name of its own in the account', function () {
    $account = User::factory()->withAccount()->create()->currentAccount;
    Integration::factory()->create(['name' => 'My Claude']);

    $integration = app(CreateIntegration::class)->handle($account, ['name' => ' My Claude ']);

    expect($integration->fresh())->name->toBe('My Claude')->is_active->toBeTrue()->account_id->toBe($account->id)
        ->and(fn () => app(CreateIntegration::class)->handle($account, ['name' => 'My Claude']))
        ->toThrow(ValidationException::class, 'The name has already been taken.');
});

it('renames an integration, but not to another\'s name', function () {
    $integration = Integration::factory()->create(['name' => 'Chat']);
    Integration::factory()->for($integration->account)->create(['name' => 'Code']);

    app(RenameIntegration::class)->handle($integration, ['name' => 'My Claude']);
    expect($integration->fresh()->name)->toBe('My Claude');

    app(RenameIntegration::class)->handle($integration, ['name' => 'Code']);
})->throws(ValidationException::class, 'The name has already been taken.');
