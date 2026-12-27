<?php

use App\Livewire\Settings\Integrations;
use App\Models\Integration;
use App\Models\User;
use JamesGifford\Auth\SystemRole;
use Livewire\Livewire;

it('shows the account\'s integrations and how to connect', function () {
    $this->freezeSecond();
    $user = User::factory()->withAccount()->create();
    Integration::factory()->for($user->currentAccount)->create(['name' => 'Chat', 'last_used_at' => now()->subHours(2)]);
    Integration::factory()->for($user->currentAccount)->off()->create(['name' => 'Code']);
    Integration::factory()->create(['name' => 'Theirs']);

    $this->actingAs($user)->get(route('integrations.edit'))->assertOk()
        ->assertSeeInOrder(['Chat', 'On', '2 hours ago', 'Code', 'Off', 'Not used yet'])
        ->assertSee([url('/mcp'), 'claude mcp add --transport http'])
        ->assertDontSee('Theirs');
});

it('adds, renames and switches an integration', function () {
    $user = User::factory()->withAccount()->create();
    $page = Livewire::actingAs($user)->test(Integrations::class)
        ->set('integrationForm.name', 'Chat')->call('create')->assertHasNoErrors()->assertSet('integrationForm.name', '');
    $integration = $user->currentAccount->integrations()->sole();

    $page->set("names.{$integration->public_id}", 'My Claude')->call('rename', $integration->public_id)
        ->call('switch', $integration->public_id, false)->assertSee('Switch on');

    expect($integration->fresh())->name->toBe('My Claude')->is_active->toBeFalse();
});

it('shows why a name was refused', function () {
    $integration = Integration::factory()->create(['name' => 'Chat']);

    Livewire::actingAs($integration->account->owner)->test(Integrations::class)
        ->set('integrationForm.name', 'Chat')->call('create')
        ->assertHasErrors('integrationForm.name')->assertSee('The name has already been taken.');
});

it('refuses changes by a member who is not an administrator', function (string $method, Closure $arguments) {
    $integration = Integration::factory()->create(['name' => 'Chat']);
    $member = User::factory()->memberOf($integration->account, SystemRole::MEMBER)->create();

    Livewire::actingAs($member)->test(Integrations::class)
        ->assertDontSee(['Add integration', 'Switch off'])
        ->set('integrationForm.name', 'New')
        ->call($method, ...$arguments($integration))->assertForbidden();

    expect(Integration::sole())->name->toBe('Chat')->is_active->toBeTrue();
})->with([
    'create' => ['create', fn () => []],
    'rename' => ['rename', fn (Integration $integration) => [$integration->public_id]],
    'switch' => ['switch', fn (Integration $integration) => [$integration->public_id, false]],
]);

it('cannot switch another account\'s integration', function () {
    $integration = Integration::factory()->create();

    Livewire::actingAs(User::factory()->withAccount()->create())->test(Integrations::class)
        ->call('switch', $integration->public_id, false)->assertNotFound();

    expect($integration->fresh()->is_active)->toBeTrue();
});
