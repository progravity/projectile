<?php

use App\Livewire\Settings\IssueTemplate;
use App\Mcp\Tools\GetAccountTool;
use App\Models\Account;
use App\Models\Integration;
use App\Models\User;
use JamesGifford\Auth\SystemRole;
use Livewire\Livewire;

it('changes the template, which the account tool returns', function () {
    $integration = Integration::factory()->create();
    $account = $integration->account;

    Livewire::actingAs($account->owner)->test(IssueTemplate::class)
        ->assertSet('templateForm.headings', "Context\nWhat should happen\nConstraints\nDone when\nHow to check")
        ->set('templateForm', ['template' => "## Why\n", 'headings' => "## Why\n\n Done when \n"])
        ->call('save')
        ->assertHasNoErrors();

    expect(readTool($integration->fresh(), GetAccountTool::class)['issue_template'])
        ->toBe(['text' => "## Why\n", 'required_headings' => ['Why', 'Done when']]);
    $this->assertDatabaseHas('changes', ['subject_type' => 'account', 'subject_id' => $account->id, 'what' => 'changed the issue template']);
});

it('refuses a heading given twice', function () {
    $user = User::factory()->withAccount()->create();

    Livewire::actingAs($user)->test(IssueTemplate::class)
        ->set('templateForm.headings', "Why\nwhy")
        ->call('save')
        ->assertSee('Give each heading once.');

    expect($user->currentAccount->fresh()->issue_headings)->toHaveCount(5);
});

it('shows the template to a member, who cannot change it', function () {
    $account = User::factory()->withAccount()->create()->currentAccount;
    $member = User::factory()->memberOf($account, SystemRole::MEMBER)->create();

    Livewire::actingAs($member)->test(IssueTemplate::class)
        ->assertSee('Required headings: Context, What should happen')
        ->set('templateForm.headings', 'Mine')
        ->call('save')
        ->assertForbidden();

    expect(Account::query()->whereKey($account->id)->sole()->issue_headings)->toHaveCount(5);
});
