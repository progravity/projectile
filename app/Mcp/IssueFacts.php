<?php

namespace App\Mcp;

use App\Actions\Epics\AddIssueToEpic;
use App\Actions\Epics\RemoveIssueFromEpic;
use App\Actions\Epics\SetIssueMilestone;
use App\Actions\Issues\AddIssueNeed;
use App\Actions\Issues\ChangeIssueLabels;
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
        private ChangeIssueLabels $changeLabels,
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
        $changesLabels = $this->changesSome($input, 'labels');
        $changesNeeds = $this->changesSome($input, 'needs');

        if ($input->has('status')) {
            $this->changeStatus->handle($issue, StatusKind::from($input->string('status')));
        }

        if ($input->has('labels')) {
            $this->setLabels->handle($issue, $input->strings('labels'));
        }

        if ($changesLabels) {
            $this->changeLabels->handle($issue, $input->strings('add_labels'), $input->strings('remove_labels'));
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

        if ($changesNeeds) {
            $this->changeNeeds($issue, $input->strings('add_needs'), $input->strings('remove_needs'));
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
     * Whether the input adds or removes single labels or needs, which it
     * cannot do while also replacing all of them.
     */
    private function changesSome(Input $input, string $name): bool
    {
        $changes = $input->has("add_{$name}") || $input->has("remove_{$name}");

        if ($changes && $input->has($name)) {
            throw new Refusal("Send {$name} to replace all of them, or add_{$name} and remove_{$name} to change some, not both.");
        }

        return $changes;
    }

    /**
     * @param  list<string>  $identifiers
     */
    private function setNeeds(Issue $issue, array $identifiers): void
    {
        $wanted = $this->identifiers($issue, $identifiers);
        $current = $issue->needs()->with('project')->get()->map(fn (Issue $needed): string => $needed->identifier())->all();

        $this->changeNeeds($issue, array_diff($wanted, $current), array_diff($current, $wanted));
    }

    /**
     * @param  array<int, string>  $add
     * @param  array<int, string>  $remove
     */
    private function changeNeeds(Issue $issue, array $add, array $remove): void
    {
        $add = $this->identifiers($issue, $add);

        // One that is both added and removed ends up needed, as with labels.
        foreach (array_diff($this->identifiers($issue, $remove), $add) as $identifier) {
            $this->removeNeed->handle($issue, $identifier);
        }

        foreach ($add as $identifier) {
            $this->addNeed->handle($issue, $identifier);
        }
    }

    /**
     * The identifiers of the issues named, by identifier or public ID, so that
     * the same issue is always named the same way. One that is not in the
     * project is left as it is, for the action to refuse.
     *
     * @param  array<int, string>  $names
     * @return array<int, string>
     */
    private function identifiers(Issue $issue, array $names): array
    {
        return array_map(function (string $name) use ($issue): string {
            $name = trim($name);

            return str_contains($name, '_')
                ? $issue->project->issues()->identifiedBy($name)->first()?->identifier() ?? $name
                : Str::upper($name);
        }, $names);
    }
}
