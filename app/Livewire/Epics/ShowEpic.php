<?php

namespace App\Livewire\Epics;

use App\Actions\Epics\AddIssueToEpic;
use App\Actions\Epics\AddMilestone;
use App\Actions\Epics\ChangeEpicStatus;
use App\Actions\Epics\LeaveIssueOut;
use App\Actions\Epics\MoveIssueInRunOrder;
use App\Actions\Epics\PutIssueInRunOrder;
use App\Actions\Epics\RemoveIssueFromEpic;
use App\Actions\Epics\RemoveMilestone;
use App\Actions\Epics\SetIssueMilestone;
use App\Actions\Epics\UpdateEpic;
use App\Actions\Epics\UpdateMilestone;
use App\Actions\Epics\UpdateRunOrderRow;
use App\Enums\EpicStatus;
use App\Livewire\Concerns\ActsInAccount;
use App\Models\Epic;
use App\Models\Milestone;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ShowEpic extends Component
{
    use ActsInAccount;

    private const array EPIC_FIELDS = [
        'name', 'summary', 'outcome', 'done_means', 'not_included', 'after_run',
        'repository', 'branch', 'commit_message_form', 'time_cap_hours',
    ];

    #[Locked]
    public string $epicId = '';

    public bool $editing = false;

    /** @var array<string, mixed> */
    public array $epicForm = [];

    public string $status = '';

    /** @var array<string, mixed> */
    public array $milestoneForm = ['name' => '', 'description' => ''];

    /** @var array<string, array<string, mixed>> The milestones being edited, by public ID. */
    public array $milestoneForms = [];

    /** @var array<string, mixed> */
    public array $issueForm = ['issue' => '', 'delivers' => ''];

    /** The identifier of the issue whose place in the epic is being edited, or empty. */
    public string $editingIssue = '';

    /** @var array<string, mixed> The milestone is a public ID, or empty for none. */
    public array $rowForm = ['delivers' => '', 'milestone' => '', 'reason' => ''];

    public function mount(string $epicId): void
    {
        $this->epicId = $epicId;
        $this->epic();
    }

    public function edit(): void
    {
        $epic = $this->epic();

        $this->epicForm = $epic->only(self::EPIC_FIELDS);
        $this->status = $epic->status->value;
        $this->milestoneForms = $epic->milestones->mapWithKeys(fn (Milestone $milestone): array => [
            $milestone->public_id => $milestone->only('name', 'description'),
        ])->all();
        $this->editing = true;
    }

    public function cancelEdit(): void
    {
        $this->resetErrorBag();
        $this->editing = false;
    }

    public function save(UpdateEpic $updateEpic, ChangeEpicStatus $changeStatus): void
    {
        $this->change(function () use ($updateEpic, $changeStatus): void {
            $status = EpicStatus::tryFrom($this->status) ?? throw ValidationException::withMessages([
                'status' => __('Choose one of the statuses.'),
            ]);

            DB::transaction(function () use ($updateEpic, $changeStatus, $status): void {
                $changeStatus->handle($updateEpic->handle($this->epic(), $this->epicForm), $status);
            });
        }, 'epicForm');

        $this->editing = false;
    }

    public function addMilestone(AddMilestone $addMilestone): void
    {
        $milestone = $this->change(
            fn () => $addMilestone->handle($this->epic(), $this->milestoneForm),
            'milestoneForm',
        );

        $this->milestoneForms[$milestone->public_id] = $milestone->only('name', 'description');
        $this->reset('milestoneForm');
    }

    public function saveMilestone(string $milestoneId, UpdateMilestone $updateMilestone): void
    {
        $milestone = $this->milestone($milestoneId);

        $this->change(
            fn () => $updateMilestone->handle($milestone, $this->milestoneForms[$milestoneId] ?? []),
            "milestoneForms.{$milestoneId}",
        );
    }

    public function removeMilestone(string $milestoneId, RemoveMilestone $removeMilestone): void
    {
        $milestone = $this->milestone($milestoneId);

        $this->change(fn () => $removeMilestone->handle($milestone));

        unset($this->milestoneForms[$milestoneId]);
    }

    public function addIssue(AddIssueToEpic $addIssue): void
    {
        $identifier = $this->issueForm['issue'] ?? '';

        $this->change(
            fn () => $addIssue->handle($this->epic(), is_string($identifier) ? $identifier : '', $this->issueForm),
            'issueForm',
        );

        $this->reset('issueForm');
    }

    /**
     * Handle a row dropped at a new place. The browser counts places from 0.
     */
    public function move(string $identifier, int $place, MoveIssueInRunOrder $moveIssue): void
    {
        $this->change(fn () => $moveIssue->handle($this->epic(), $identifier, $place + 1));
    }

    public function editRow(string $identifier): void
    {
        $row = $this->epic()->epicIssues()->with(['milestone', 'issue.project'])
            ->whereHas('issue', fn (Builder $issue) => $issue->identifiedBy($identifier))->firstOrFail();

        $this->resetErrorBag();
        $this->editingIssue = $row->issue->identifier();
        $this->rowForm = [
            'delivers' => $row->delivers,
            'milestone' => $row->milestone->public_id ?? '',
            'reason' => $row->left_out_reason,
        ];
    }

    public function closeRow(): void
    {
        $this->resetErrorBag();
        $this->reset('editingIssue', 'rowForm');
    }

    public function saveRow(UpdateRunOrderRow $updateRow, SetIssueMilestone $setMilestone): void
    {
        $this->changeRow(function (Epic $epic, string $identifier) use ($updateRow, $setMilestone): void {
            $milestone = $this->rowForm['milestone'] ?? '';

            $updateRow->handle($epic, $identifier, ['delivers' => $this->rowForm['delivers'] ?? null]);
            $setMilestone->handle($epic, $identifier, is_string($milestone) && $milestone !== '' ? $milestone : null);
        });
    }

    public function leaveOut(LeaveIssueOut $leaveOut): void
    {
        $this->changeRow(fn (Epic $epic, string $identifier) => $leaveOut->handle($epic, $identifier, $this->rowForm));
    }

    public function putInRunOrder(PutIssueInRunOrder $putInRunOrder): void
    {
        $this->changeRow(fn (Epic $epic, string $identifier) => $putInRunOrder->handle($epic, $identifier));
    }

    public function removeIssue(RemoveIssueFromEpic $removeIssue): void
    {
        $this->changeRow(fn (Epic $epic, string $identifier) => $removeIssue->handle($epic, $identifier));
    }

    public function render(): View
    {
        $epic = $this->epic()->load([
            'project', 'author', 'milestones', 'runOrder.milestone', 'leftOut.milestone',
            'leftOut.issue:id,project_id,number,title,status_id', 'leftOut.issue.project:id,prefix', 'leftOut.issue.status',
            'latestRun.entries:id,run_id,outcome',
        ]);

        return view('livewire.epics.show-epic', [
            'account' => $this->account(),
            'epic' => $epic,
            'rows' => $epic->standing(),
            'nextIssue' => $epic->nextIssue(),
            'runs' => $epic->runs()->select(['id', 'public_id', 'epic_id', 'model', 'result', 'started_at'])
                ->withCount('entries')->get(),
            'statuses' => EpicStatus::cases(),
        ])->title($epic->name)->layoutData(['project' => $epic->project, 'section' => 'epics', 'epic' => $epic]);
    }

    /**
     * Make a change to the row being edited, then close its form.
     *
     * @param  callable(Epic, string): mixed  $change
     */
    private function changeRow(callable $change): void
    {
        $this->change(
            fn () => DB::transaction(fn () => $change($this->epic(), $this->editingIssue)),
            'rowForm',
        );

        $this->closeRow();
    }

    private function epic(): Epic
    {
        return $this->account()->epics()->where('public_id', $this->epicId)->firstOrFail();
    }

    private function milestone(string $milestoneId): Milestone
    {
        return $this->epic()->milestones()->where('public_id', $milestoneId)->firstOrFail();
    }
}
