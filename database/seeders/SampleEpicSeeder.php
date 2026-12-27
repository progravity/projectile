<?php

namespace Database\Seeders;

use App\Actions\Epics\AddIssueToEpic;
use App\Actions\Epics\AddMilestone;
use App\Actions\Epics\CreateEpic;
use App\Actions\Epics\LeaveIssueOut;
use App\Actions\Epics\SetIssueMilestone;
use App\Actions\Issues\AddIssueNeed;
use App\Actions\Issues\ChangeIssueStatus;
use App\Actions\Issues\CreateIssue;
use App\Actions\Issues\SetIssueReady;
use App\Actions\Runs\EndRun;
use App\Actions\Runs\RecordRunOutcome;
use App\Actions\Runs\StartRun;
use App\Actions\Runs\StartRunEntry;
use App\Enums\RunOutcome;
use App\Enums\RunResult;
use App\Enums\StatusKind;
use App\Models\Account;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * One epic to look at while developing, in the sample project, with a finished
 * run. Local only, and skipped once the project has an epic.
 */
class SampleEpicSeeder extends Seeder
{
    /**
     * Each issue's title, what it delivers, and the places of the ones it needs.
     */
    private const array ISSUES = [
        ['Store bookings', 'A table and model for bookings', []],
        ['Show free times', 'A page listing the times that can be booked', [0]],
        ['Send a confirmation', 'An email to the visitor', [0]],
        ['Take a deposit', 'A payment when booking', []],
        ['Book a time', 'A form that books a free time', [1]],
        ['Refund a deposit', 'A refund when a booking is canceled', [3]],
        ['Sync with a calendar', null, []],
    ];

    public function run(
        CreateEpic $createEpic,
        AddMilestone $addMilestone,
        CreateIssue $createIssue,
        ChangeIssueStatus $changeStatus,
        SetIssueReady $setReady,
        AddIssueNeed $addNeed,
        AddIssueToEpic $addToEpic,
        SetIssueMilestone $setMilestone,
        LeaveIssueOut $leaveOut,
        StartRun $startRun,
        StartRunEntry $startEntry,
        RecordRunOutcome $recordOutcome,
        EndRun $endRun,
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

        if ($project === null || $project->epics()->exists()) {
            return;
        }

        $epic = $createEpic->handle($project, $owner, [
            'name' => 'Online booking',
            'summary' => 'Visitors book and pay for a time on the site.',
            'outcome' => "A visitor can book a free time **without calling**.\n\nThe owner sees each booking as it arrives.",
            'done_means' => "- A booking can be made and paid for.\n- The visitor gets an email.",
            'not_included' => '- Bookings that repeat.',
            'after_run' => "1. Try a booking on staging.\n2. Turn on live payments.",
            'repository' => 'example/demo',
            'branch' => 'epic/online-booking',
            'commit_message_form' => '{issue}: {title}',
            'time_cap_hours' => 3,
        ]);
        $milestone = $addMilestone->handle($epic, ['name' => 'Payments']);

        $identifiers = [];

        foreach (self::ISSUES as [$title, $delivers, $needs]) {
            $issue = $createIssue->handle($project, $owner, [
                'title' => $title,
                'description' => "## Context\n\nPart of online booking.\n\n## What should happen\n\n".($delivers ?? 'To be decided')
                    .".\n\n## Constraints\n\nNone.\n\n## Done when\n\nIt works on staging.\n\n## How to check\n\nTry it.",
            ]);
            $changeStatus->handle($issue, StatusKind::Todo);
            $setReady->handle($issue, true);

            foreach ($needs as $place) {
                $addNeed->handle($issue, $identifiers[$place]);
            }

            $addToEpic->handle($epic, $issue->identifier(), ['delivers' => $delivers]);
            $identifiers[] = $issue->identifier();
        }

        $setMilestone->handle($epic, $identifiers[3], $milestone->public_id);
        $setMilestone->handle($epic, $identifiers[5], $milestone->public_id);
        $leaveOut->handle($epic, $identifiers[6], ['reason' => 'Waits for a decision on which calendars to support.']);

        $run = $startRun->handle($epic, $owner, [
            'model' => 'Sample model',
            'effort' => 'high',
            'starting_commit' => '1f0c9a7',
        ]);
        $run->started_at = now()->subHours(2);
        $run->save();

        $outcomes = [
            [RunOutcome::Closed, ['commit' => '8d21b04', 'checks_passed' => true, 'deploy_notes' => 'Run the migrations.']],
            [RunOutcome::NeedsReview, [
                'commit' => 'c47e6f2',
                'checks_passed' => true,
                'question' => 'Should times that have passed be hidden or shown as taken?',
                'deviations' => 'The page lists **one week** at a time, not a month.',
                'draft_copy' => "> Pick a time that suits you.\n\nShown above the list.",
            ]],
            [RunOutcome::SetAside, [
                'commit' => '5b9d310',
                'checks_passed' => false,
                'note' => 'side/send-a-confirmation',
                'noticed' => '- The mail settings have no sender name.',
            ]],
            [RunOutcome::Stopped, ['note' => 'There are no test keys for the payment provider.']],
        ];

        foreach ($outcomes as $place => [$outcome, $input]) {
            $recordOutcome->handle($startEntry->handle($run, $identifiers[$place]), $outcome, $input);
        }

        $endRun->handle($run, RunResult::Finished, [
            'summary' => "Worked **four issues**. One is closed.\n\n- Payments cannot go on without test keys.",
        ]);
    }
}
