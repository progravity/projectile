<?php

namespace App\Mcp;

use App\Actions\Epics\AddIssueToEpic;
use App\Actions\Epics\RemoveIssueFromEpic;
use App\Actions\Epics\SetIssueMilestone;
use App\Actions\Issues\AddIssueNeed;
use App\Actions\Issues\ChangeIssueStatus;
use App\Actions\Issues\RemoveIssueNeed;
use App\Actions\Issues\SetIssueDomain;
use App\Actions\Issues\SetIssueLabels;
use App\Actions\Issues\SetIssueReady;
use App\Enums\StatusKind;
use App\Models\Epic;
use App\Models\Issue;
use Illuminate\Support\Str;

/**
 * Sets whichever facts of an issue a tool call gives, each with its own action.
 */
class IssueFacts
{
    public function __construct(
        private ChangeIssueStatus $changeStatus,
        private SetIssueLabels $setLabels,
        private SetIssueDomain $setDomain,
        private SetIssueReady $setReady,
        private AddIssueNeed $addNeed,
        private RemoveIssueNeed $removeNeed,
        private AddIssueToEpic $addToEpic,
        private RemoveIssueFromEpic $removeFromEpic,
        private SetIssueMilestone $setMilestone,
    ) {}

    /**
     * @param  Epic|null  $epic  the epic the input names, or null to take the issue out of its epic
     */
    public function apply(Issue $issue, Input $input, ?Epic $epic): void
    {
        if ($input->has('status')) {
            $this->changeStatus->handle($issue, StatusKind::from($input->string('status')));
        }

        if ($input->has('labels')) {
            $this->setLabels->handle($issue, $input->strings('labels'));
        }

        if ($input->has('domain')) {
            $this->setDomain->handle($issue, $input->optionalString('domain'));
        }

        if ($input->has('ready')) {
            $this->setReady->handle($issue, $input->boolean('ready'));
        }

        // Out of the old epic before the needs change, and into the new one after, so its order fits them.
        $current = $issue->epicIssue()->first()?->epic;
        $moves = $input->has('epic') && $current?->id !== $epic?->id;

        if ($moves && $current !== null) {
            $this->removeFromEpic->handle($current, $issue->identifier());
        }

        if ($input->has('needs')) {
            $this->setNeeds($issue, $input->strings('needs'));
        }

        if ($moves && $epic !== null) {
            $this->addToEpic->handle($epic, $issue->identifier());
        }

        if ($input->has('milestone')) {
            $in = $issue->epicIssue()->first()->epic
                ?? throw new Refusal("{$issue->identifier()} is in no epic, so it has no milestone. Give the epic too.");
            $this->setMilestone->handle($in, $issue->identifier(), $input->optionalString('milestone'));
        }
    }

    /**
     * @param  list<string>  $identifiers
     */
    private function setNeeds(Issue $issue, array $identifiers): void
    {
        $wanted = array_map(fn (string $identifier): string => Str::upper(trim($identifier)), $identifiers);
        $current = $issue->needs()->with('project')->get()->map(fn (Issue $needed): string => $needed->identifier())->all();

        foreach (array_diff($current, $wanted) as $identifier) {
            $this->removeNeed->handle($issue, $identifier);
        }

        foreach (array_diff($wanted, $current) as $identifier) {
            $this->addNeed->handle($issue, $identifier);
        }
    }
}
