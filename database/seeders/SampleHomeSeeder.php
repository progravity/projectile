<?php

namespace Database\Seeders;

use App\Actions\Documents\FeatureDocument;
use App\Actions\FollowUps\AddFollowUp;
use App\Actions\FollowUps\CloseFollowUp;
use App\Actions\Integrations\CreateIntegration;
use App\Actions\Issues\CreateIssue;
use App\Actions\Issues\SetIssueLabels;
use App\Actions\PickUp\WritePickUp;
use App\Actions\WorkflowFacts\SetWorkflowFacts;
use App\Enums\IntegrationRole;
use App\Models\Account;
use App\Models\Label;
use App\Models\User;
use App\Support\CurrentAuthor;
use Illuminate\Database\Seeder;

/**
 * What the sample project's home page shows beside its epic and run: Pick up
 * here, a featured document, and something of every kind waiting. Local only,
 * and skipped once the project has a Pick up here.
 */
class SampleHomeSeeder extends Seeder
{
    private const string INTEGRATION = 'Demo Claude Code';

    public function run(
        CreateIntegration $createIntegration,
        SetWorkflowFacts $setFacts,
        FeatureDocument $featureDocument,
        CreateIssue $createIssue,
        SetIssueLabels $setLabels,
        AddFollowUp $addFollowUp,
        CloseFollowUp $closeFollowUp,
        WritePickUp $writePickUp,
        CurrentAuthor $currentAuthor,
    ): void {
        if (! app()->isLocal()) {
            return;
        }

        $owner = User::query()->where('email', 'owner@dev.test')->first();
        $account = $owner?->ownedAccounts()->first();

        if ($owner === null || ! $account instanceof Account) {
            return;
        }

        $project = $account->projects()->where('prefix', SampleProjectSeeder::PREFIX)->first();

        if ($project === null || $project->pickUpList()->exists()) {
            return;
        }

        $setFacts->handle($account, [
            'main_branch' => 'main',
            'quick_checks' => 'php artisan test --filter=…',
            'final_checks' => 'composer test',
            'migrate_command' => 'php artisan migrate',
            'protected_paths' => 'docs/plan.md',
        ]);
        $setFacts->handle($project, ['repository' => 'example/demo', 'quick_checks' => 'npm test']);

        $document = $project->documents()->orderBy('id')->first();

        if ($document !== null) {
            $featureDocument->handle($document, true);
        }

        $manual = $createIssue->handle($project, $owner, ['title' => 'Point the domain at the new server']);
        $setLabels->handle($manual, $account->labels()->where('name', Label::MANUAL)->pluck('public_id')->all());

        $integration = $account->integrations()->where('name', self::INTEGRATION)->first() ?? $createIntegration->handle($account, [
            'name' => self::INTEGRATION, 'role' => IntegrationRole::Builder->value, 'model' => 'Sample model',
        ]);

        $currentAuthor->actAs($integration, function () use ($project, $integration, $createIssue, $addFollowUp, $closeFollowUp, $writePickUp): void {
            $createIssue->handle($project, $integration, [
                'title' => 'The booking page is slow with many times',
                'description' => 'Noticed while listing free times. It has no sections yet, so it cannot be marked ready.',
            ]);

            $run = $project->runs()->latest('id')->first();
            $entry = $run?->entries()->with('issue')->first();

            $addFollowUp->handle($project, $integration, [
                'text' => 'The mail settings have no sender name. Choose one before the first confirmation goes out.',
            ], $run, $entry?->issue);
            $addFollowUp->handle($project, $integration, ['text' => 'Ask the payment provider for test keys.'], $run);
            $closeFollowUp->handle($addFollowUp->handle($project, $integration, ['text' => 'Check that staging has the new tables.']));

            $writePickUp->handle($project, $integration, ['steps' => [
                ['text' => 'Pull the latest changes', 'command' => 'git pull', 'is_done' => true],
                ['text' => 'Try a booking on the local site', 'command' => "php artisan migrate\nnpm run dev"],
                ['text' => 'Answer the question on the free times page'],
                ['text' => 'Go on with the epic in Claude Code', 'command' => "Run the epic DEMO/online-booking from Projectile.\nStop after two issues."],
            ]]);
        });
    }
}
