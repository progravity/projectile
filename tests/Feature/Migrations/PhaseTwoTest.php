<?php

use App\Enums\IntegrationRole;
use App\Models\Integration;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('makes the integrations there already are Planners, and a new one a Builder', function () {
    $account = User::factory()->withAccount()->create()->currentAccount;
    $migration = require database_path('migrations/2026_12_28_100000_add_role_and_model_to_integrations_table.php');
    $rules = require database_path('migrations/2026_12_29_100005_refuse_impossible_rows.php');
    $rules->down();
    $migration->down();
    $add = fn (string $name) => DB::table('integrations')->insert(['public_id' => $name, 'account_id' => $account->id, 'name' => $name]);
    $add('Before');

    $migration->up();
    $rules->up();
    $add('After');

    expect(Integration::query()->orderBy('name')->pluck('role', 'name')->all())
        ->toBe(['After' => IntegrationRole::Builder, 'Before' => IntegrationRole::Planner]);
});

it('gives the accounts there already are the issue template', function () {
    $account = User::factory()->withAccount()->create()->currentAccount->fresh();
    $migration = require database_path('migrations/2026_12_28_100005_add_issue_template_and_workflow_facts.php');
    $migration->down();

    $migration->up();

    expect($account->fresh()->only(['issue_template', 'issue_headings']))->toBe($account->only(['issue_template', 'issue_headings']));
});
