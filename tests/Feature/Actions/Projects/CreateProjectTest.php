<?php

use App\Actions\Projects\CreateProject;
use App\Models\Project;
use App\Models\User;
use Illuminate\Validation\ValidationException;

it('creates a project from only a name and a prefix', function () {
    $account = User::factory()->withAccount()->create()->ownedAccounts()->sole();

    $project = app(CreateProject::class)->handle($account, ['name' => ' CodeBearing ', 'prefix' => 'CB'])->fresh();

    expect($project)
        ->name->toBe('CodeBearing')
        ->prefix->toBe('CB')
        ->description->toBeNull()
        ->account_id->toBe($account->id)
        ->and($project->domains)->toBeEmpty();
});

it('requires a name and a prefix', function () {
    $account = User::factory()->withAccount()->create()->ownedAccounts()->sole();

    expect(fn () => app(CreateProject::class)->handle($account, ['name' => ' ']))
        ->toThrow(function (ValidationException $exception) {
            expect($exception->errors())->toHaveKeys(['name', 'prefix']);
        });
});

it('accepts a prefix of 2 to 5 capital letters', function (string $prefix) {
    $account = User::factory()->withAccount()->create()->ownedAccounts()->sole();

    expect(app(CreateProject::class)->handle($account, ['name' => 'A', 'prefix' => $prefix])->prefix)->toBe($prefix);
})->with(['two' => 'AB', 'five' => 'ABCDE']);

it('rejects any other prefix', function (string $prefix) {
    $account = User::factory()->withAccount()->create()->ownedAccounts()->sole();

    expect(fn () => app(CreateProject::class)->handle($account, ['name' => 'A', 'prefix' => $prefix]))
        ->toThrow(ValidationException::class, 'The prefix must be 2 to 5 capital letters.');
    expect(Project::count())->toBe(0);
})->with(['one letter' => 'A', 'six letters' => 'ABCDEF', 'lowercase' => 'cb', 'a digit' => 'C1', 'accented' => 'ÉA']);

it('rejects a prefix already used in the account', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);

    expect(fn () => app(CreateProject::class)->handle($project->account, ['name' => 'A', 'prefix' => 'CB']))
        ->toThrow(ValidationException::class, 'Another project already uses this prefix.');
});

it('allows a prefix that another account uses', function () {
    Project::factory()->create(['prefix' => 'CB']);
    $account = User::factory()->withAccount()->create()->ownedAccounts()->sole();

    app(CreateProject::class)->handle($account, ['name' => 'A', 'prefix' => 'CB']);

    expect($account->projects()->where('prefix', 'CB')->exists())->toBeTrue();
});
