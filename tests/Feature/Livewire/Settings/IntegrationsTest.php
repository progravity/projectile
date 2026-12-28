<?php

use App\Enums\IntegrationRole;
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

    $page->call('edit', $integration->public_id)->set('editForm.name', 'My Claude')->call('save')->assertSet('editing', '')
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
        ->set('editing', $integration->public_id)
        ->set('editForm', ['name' => 'New', 'role' => 'planner', 'model' => ''])
        ->call($method, ...$arguments($integration))->assertForbidden();

    expect(Integration::sole())->name->toBe('Chat')->is_active->toBeTrue();
})->with([
    'create' => ['create', fn () => []],
    'save' => ['save', fn () => []],
    'switch' => ['switch', fn (Integration $integration) => [$integration->public_id, false]],
]);

it('cannot switch another account\'s integration', function () {
    $integration = Integration::factory()->create();

    Livewire::actingAs(User::factory()->withAccount()->create())->test(Integrations::class)
        ->call('switch', $integration->public_id, false)->assertNotFound();
    Livewire::test(Integrations::class)->call('edit', $integration->public_id)->assertNotFound();

    expect($integration->fresh()->is_active)->toBeTrue();
});

it('adds a Builder unless told otherwise, and changes its role and fixed model', function () {
    $user = User::factory()->withAccount()->create();
    $page = Livewire::actingAs($user)->test(Integrations::class)->set('integrationForm.name', 'Code')->call('create');
    $code = $user->currentAccount->integrations()->sole();
    expect($code)->role->toBe(IntegrationRole::Builder)->model->toBeNull();

    $page->set('integrationForm', ['name' => 'Chat', 'role' => 'planner', 'model' => 'Fable 5.2'])->call('create')->assertHasNoErrors();
    expect($user->currentAccount->integrations()->where('name', 'Chat')->sole())
        ->role->toBe(IntegrationRole::Planner)->model->toBe('Fable 5.2');

    $page->call('edit', $code->public_id)->assertSet('editForm', ['name' => 'Code', 'role' => 'builder', 'model' => ''])
        ->set('editForm.role', 'planner')->set('editForm.model', 'Opus 5.6')->call('save')->assertHasNoErrors();
    expect($code->fresh())->role->toBe(IntegrationRole::Planner)->model->toBe('Opus 5.6');

    $page->call('edit', $code->public_id)->set('editForm', ['name' => 'Renamed', 'role' => 'boss', 'model' => ''])->call('save')
        ->assertHasErrors('editForm.role');
    expect($code->fresh())->name->toBe('Code')->model->toBe('Opus 5.6');

    $page->set('editForm.role', 'planner')->call('save')->assertHasNoErrors();
    expect($code->fresh())->name->toBe('Renamed')->model->toBeNull();
});

it('still marks the current page of the settings after a change', function () {
    Livewire::actingAs(User::factory()->withAccount()->create())->test(Integrations::class)
        ->set('integrationForm.name', 'Claude')
        ->call('create')->assertHasNoErrors()
        ->assertSeeHtml('aria-current="page"');
});
