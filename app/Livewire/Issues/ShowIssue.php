<?php

namespace App\Livewire\Issues;

use App\Actions\Issues\AddComment;
use App\Actions\Issues\AddIssueNeed;
use App\Actions\Issues\ChangeIssueStatus;
use App\Actions\Issues\RemoveIssueNeed;
use App\Actions\Issues\SetIssueDomain;
use App\Actions\Issues\SetIssueLabels;
use App\Actions\Issues\SetIssueReady;
use App\Actions\Issues\UpdateIssue;
use App\Enums\StatusKind;
use App\Livewire\Concerns\ActsInAccount;
use App\Models\Issue;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ShowIssue extends Component
{
    use ActsInAccount;

    #[Locked]
    public string $identifier = '';

    public bool $editing = false;

    public bool $editingFacts = false;

    public bool $editingNeeds = false;

    /** @var array<string, mixed> */
    public array $issueForm = ['title' => '', 'description' => '', 'agent_notes' => ''];

    /** The kind of the issue's status. */
    public string $status = '';

    /** The public ID of the issue's domain, or empty for none. */
    public string $domain = '';

    public bool $ready = false;

    /** @var array<array-key, mixed> The public IDs of the issue's labels. */
    public array $labels = [];

    /** The identifier of an issue to add to the ones this needs. */
    public string $needs = '';

    /** @var array<string, mixed> */
    public array $commentForm = ['body' => ''];

    public function mount(string $identifier): void
    {
        $issue = $this->account()->issues()->identifiedBy($identifier)->firstOrFail();

        $this->identifier = $issue->identifier();
        $this->fillFacts($issue);
    }

    public function edit(): void
    {
        $this->issueForm = $this->issue()->only(['title', 'description', 'agent_notes']);
        $this->editing = true;
    }

    public function cancelEdit(): void
    {
        $this->resetErrorBag();
        $this->editing = false;
    }

    public function save(UpdateIssue $updateIssue): void
    {
        $this->change(fn () => $updateIssue->handle($this->issue(), $this->issueForm), 'issueForm');

        $this->editing = false;
    }

    public function editFacts(): void
    {
        $this->fillFacts($this->issue());
        $this->editingFacts = true;
    }

    public function cancelFacts(): void
    {
        $this->resetErrorBag();
        $this->editingFacts = false;
    }

    public function saveFacts(
        ChangeIssueStatus $changeStatus,
        SetIssueDomain $setDomain,
        SetIssueReady $setReady,
        SetIssueLabels $setLabels,
    ): void {
        $issue = $this->issue();

        $this->change(function () use ($issue, $changeStatus, $setDomain, $setReady, $setLabels): void {
            $kind = StatusKind::tryFrom($this->status) ?? throw ValidationException::withMessages([
                'status' => __('Choose one of the statuses.'),
            ]);

            $issue->getConnection()->transaction(function () use ($issue, $kind, $changeStatus, $setDomain, $setReady, $setLabels): void {
                $changeStatus->handle($issue, $kind);
                $setDomain->handle($issue, $this->domain === '' ? null : $this->domain);
                $setReady->handle($issue, $this->ready);
                $setLabels->handle($issue, $this->labels);
            });
        });

        $this->editingFacts = false;
    }

    public function toggleNeedsEditing(): void
    {
        $this->resetErrorBag();
        $this->reset('needs');
        $this->editingNeeds = ! $this->editingNeeds;
    }

    public function addNeed(AddIssueNeed $addNeed): void
    {
        $this->change(fn () => $addNeed->handle($this->issue(), $this->needs));

        $this->reset('needs');
    }

    public function removeNeed(string $identifier, RemoveIssueNeed $removeNeed): void
    {
        $this->change(fn () => $removeNeed->handle($this->issue(), $identifier));
    }

    public function addComment(AddComment $addComment): void
    {
        $this->change(
            fn () => $addComment->handle($this->issue(), $this->user(), $this->commentForm),
            'commentForm',
        );

        $this->reset('commentForm');
    }

    public function render(): View
    {
        $account = $this->account();
        $issue = $this->issue()->load([
            'author', 'status', 'domain', 'labels', 'latestRunEntry', 'comments.author',
            'needs.project', 'needs.status', 'needs.latestRunEntry:id,issue_id,checks_passed', 'neededBy.project', 'neededBy.status',
            'epicIssue.epic', 'epicIssue.milestone', 'runEntries.run.author', 'madeFromFollowUp',
        ]);

        return view('livewire.issues.show-issue', [
            'account' => $account,
            'mayChange' => $this->user()->can('contribute', $account),
            'issue' => $issue,
            'runOrderCount' => $issue->epicIssue?->epic->runOrder()->count(),
            'statuses' => $account->statuses,
            'domains' => $issue->project->domains,
            'labelGroups' => $account->labels->groupBy(fn ($label) => $label->group ?? ''),
        ])->title("{$this->identifier} {$issue->title}")
            ->layoutData(['project' => $issue->project, 'section' => 'issues']);
    }

    private function issue(): Issue
    {
        return $this->account()->issues()->identifiedBy($this->identifier)->firstOrFail();
    }

    private function fillFacts(Issue $issue): void
    {
        $this->status = $issue->status->kind->value;
        $this->domain = $issue->domain->public_id ?? '';
        $this->ready = $issue->is_ready;
        $this->labels = $issue->labels->pluck('public_id')->all();
    }
}
