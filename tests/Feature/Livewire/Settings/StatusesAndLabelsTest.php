<?php

use App\Enums\StatusKind;
use App\Livewire\Settings\StatusesAndLabels;
use App\Models\Label;
use App\Models\User;
use JamesGifford\Auth\SystemRole;
use Livewire\Livewire;

it('shows the account\'s labels and not another\'s', function () {
    Label::factory()->create(['name' => 'Their label']);

    $this->actingAs(User::factory()->withAccount()->create())->get(route('statuses-and-labels.edit'))
        ->assertSee(['Statuses and labels', 'Improvement'])
        ->assertDontSee('Their label');
});

it('renames a status in this account only', function () {
    $user = User::factory()->withAccount()->create();
    $other = User::factory()->withAccount()->create();

    Livewire::actingAs($user)->test(StatusesAndLabels::class)
        ->assertSet('statusNames.todo', 'Todo')
        ->set('statusNames.todo', 'Up next')
        ->call('saveStatuses')
        ->assertHasNoErrors();

    $name = fn (User $user) => $user->ownedAccounts()->sole()->statuses()->where('kind', StatusKind::Todo)->sole()->name;
    expect($name($user))->toBe('Up next')->and($name($other))->toBe('Todo');
});

it('shows why a status name was refused, and saves none', function () {
    $user = User::factory()->withAccount()->create();

    Livewire::actingAs($user)->test(StatusesAndLabels::class)
        ->set('statusNames.backlog', 'Someday')
        ->set('statusNames.todo', 'Done')
        ->call('saveStatuses')
        ->assertSee('The name has already been taken.');

    expect($user->ownedAccounts()->sole()->statuses()->where('name', 'Someday')->exists())->toBeFalse();
});

it('adds a label', function () {
    $user = User::factory()->withAccount()->create();

    Livewire::actingAs($user)->test(StatusesAndLabels::class)
        ->set('labelForm', ['name' => 'Chore', 'group' => 'Type'])
        ->call('createLabel')
        ->assertSet('labelForm.name', '')
        ->assertSee('Chore');

    expect($user->ownedAccounts()->sole()->labels()->where('name', 'Chore')->sole()->group)->toBe('Type');
});

it('refuses changes by a member who is not an administrator', function (string $method, array $arguments) {
    $account = User::factory()->withAccount()->create()->ownedAccounts()->sole();
    $member = User::factory()->memberOf($account, SystemRole::MEMBER)->create();

    Livewire::actingAs($member)->test(StatusesAndLabels::class)
        ->assertDontSee('Add label')
        ->set('statusNames.todo', 'Changed')
        ->set('labelForm.name', 'Changed')
        ->call($method, ...$arguments)
        ->assertForbidden();

    expect($account->statuses()->where('name', 'Changed')->exists())->toBeFalse()
        ->and($account->labels()->where('name', 'Changed')->exists())->toBeFalse();
})->with(['saveStatuses' => ['saveStatuses', []], 'createLabel' => ['createLabel', []]]);
