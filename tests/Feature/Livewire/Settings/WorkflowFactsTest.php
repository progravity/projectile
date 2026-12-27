<?php

use App\Livewire\Settings\WorkflowFacts;
use App\Models\User;
use JamesGifford\Auth\SystemRole;
use Livewire\Livewire;

it('saves the account\'s workflow facts', function () {
    $user = User::factory()->withAccount()->create();
    $user->currentAccount->forceFill(['workflow_facts' => ['notes' => 'Old', 'main_branch' => 'main']])->save();

    Livewire::actingAs($user)->test(WorkflowFacts::class)
        ->assertSet('facts.notes', 'Old')
        ->set('facts.notes', '')
        ->set('facts.quick_checks', "one\ntwo")
        ->call('save')
        ->assertHasNoErrors();

    expect($user->currentAccount->fresh()->workflow_facts)->toEqual(['main_branch' => 'main', 'quick_checks' => "one\ntwo"]);
});

it('shows them to a member, who cannot change them', function () {
    $account = User::factory()->withAccount()->create()->currentAccount;
    $account->forceFill(['workflow_facts' => ['main_branch' => 'trunk']])->save();
    $member = User::factory()->memberOf($account, SystemRole::MEMBER)->create();

    Livewire::actingAs($member)->test(WorkflowFacts::class)
        ->assertSee(['Main branch', 'trunk'])
        ->set('facts.main_branch', 'mine')
        ->call('save')
        ->assertForbidden();

    expect($account->fresh()->workflow_facts)->toBe(['main_branch' => 'trunk']);
});
