<?php

namespace Database\Seeders;

use App\Actions\Documents\CreateDocument;
use App\Actions\Issues\AddComment;
use App\Actions\Issues\AddIssueNeed;
use App\Actions\Issues\ChangeIssueStatus;
use App\Actions\Issues\CreateIssue;
use App\Actions\Issues\SetIssueDomain;
use App\Actions\Issues\SetIssueLabels;
use App\Actions\Issues\SetIssueReady;
use App\Actions\Projects\AddDomain;
use App\Actions\Projects\CreateProject;
use App\Enums\StatusKind;
use App\Models\Account;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * One project to look at while developing, in the dev data's first account.
 * Local only, and skipped once the project is there.
 */
class SampleProjectSeeder extends Seeder
{
    public const string PREFIX = 'DEMO';

    public function run(
        CreateProject $createProject,
        AddDomain $addDomain,
        CreateIssue $createIssue,
        ChangeIssueStatus $changeStatus,
        SetIssueDomain $setDomain,
        SetIssueLabels $setLabels,
        SetIssueReady $setReady,
        AddIssueNeed $addNeed,
        AddComment $addComment,
        CreateDocument $createDocument,
    ): void {
        if (! app()->isLocal()) {
            return;
        }

        $owner = User::query()->where('email', 'owner@dev.test')->first();

        if ($owner === null) {
            return;
        }

        // The dev data leaves its users unverified, which would keep them from every page.
        if (! $owner->hasVerifiedEmail()) {
            $owner->markEmailAsVerified();
        }

        $account = $owner->ownedAccounts()->first();

        if (! $account instanceof Account || $account->projects()->where('prefix', self::PREFIX)->exists()) {
            return;
        }

        $project = $createProject->handle($account, [
            'name' => 'Demo project',
            'prefix' => self::PREFIX,
            'description' => "A sample project.\n\n- It has **two domains**.\n- Its issues are in different statuses.",
        ]);
        $pages = $addDomain->handle($project, ['name' => 'Pages']);
        $addDomain->handle($project, ['name' => 'Email']);

        $labels = $account->labels()->pluck('public_id', 'name');

        $layout = $createIssue->handle($project, $owner, [
            'title' => 'Lay out the home page',
            'description' => "## Outcome\n\nThe home page shows a heading and a short introduction.",
        ]);
        $changeStatus->handle($layout, StatusKind::Done);
        $setDomain->handle($layout, $pages->public_id);
        $setLabels->handle($layout, [$labels['Feature']]);

        $form = $createIssue->handle($project, $owner, [
            'title' => 'Add a contact form',
            'description' => "## Context\n\nVisitors have no way to write.\n\n## What should happen\n\nA visitor can send a message.\n\n```php\nMail::to(\$owner)->send(\$message);\n```\n\n## Constraints\n\nThree fields at most.\n\n## Done when\n\nThe owner gets the message.\n\n## How to check\n\nSend one.",
            'agent_notes' => '- The home page layout has a slot for this.',
        ]);
        $changeStatus->handle($form, StatusKind::Todo);
        $setDomain->handle($form, $pages->public_id);
        $setLabels->handle($form, [$labels['Feature']]);
        $setReady->handle($form, true);
        $addNeed->handle($form, $layout->identifier());
        $addComment->handle($form, $owner, ['body' => 'Keep it to **three fields**.']);

        $typo = $createIssue->handle($project, $owner, ['title' => 'The footer has a typo']);
        $setLabels->handle($typo, [$labels['Found'], $labels['Bug']]);

        $carousel = $createIssue->handle($project, $owner, ['title' => 'Add an image carousel']);
        $changeStatus->handle($carousel, StatusKind::Canceled);
        $setLabels->handle($carousel, [$labels['Idea']]);

        $createDocument->handle($project, $owner, [
            'title' => 'Demo decisions',
            'body' => "# Decisions\n\n1. The site stays plain.\n2. There is no carousel.",
        ]);
    }
}
