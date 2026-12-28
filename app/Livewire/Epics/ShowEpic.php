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
use App\Models\EpicIssue;
use App\Models\Milestone;
use App\Support\RunOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class ShowEpic extends Component
{
    use ActsInAccount;

    private const array EPIC_FIELDS = [
        'name', 'summary', 'repository', 'branch', 'commit_message_form', 'time_cap_hours',
    ];

    /** The written parts of the plan, each edited on its own. */
    private const array PARTS = ['outcome', 'done_means', 'not_included', 'after_run'];

    #[Locked]
    public string $epicId = '';

    /** The tab that is open: "plan", or anything else for the run order. */
    #[Url]
    public string $tab = '';

    public bool $showsNeeds = false;

    public bool $editing = false;

    public bool $editingOrder = false;

    /** @var array<array-key, mixed> The written parts being edited, by field. */
    public array $partForm = [];

    /** The identifier of the issue moved last, or empty. */
    public string $movedIssue = '';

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

    public function editPart(string $part): void
    {
        abort_unless(in_array($part, self::PARTS, true), 404);

        $this->partForm[$part] = $this->epic()->getAttribute($part);
    }

    public function cancelPart(string $part): void
    {
        $this->resetErrorBag("partForm.{$part}");
        unset($this->partForm[$part]);
    }

    public function savePart(string $part, UpdateEpic $updateEpic): void
    {
        abort_unless(in_array($part, self::PARTS, true), 404);

        $this->change(fn () => $updateEpic->handle($this->epic(), Arr::only($this->partForm, $part)), 'partForm');

        unset($this->partForm[$part]);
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
     * Handle a row dropped or moved to a new place. The browser counts places
     * from 0.
     */
    public function move(string $identifier, int $place, MoveIssueInRunOrder $moveIssue): void
    {
        $this->movedIssue = $identifier;
        $this->change(fn () => $moveIssue->handle($this->epic(), $identifier, $place + 1));
    }

    public function toggleOrderEditing(): void
    {
        $this->closeRow();
        $this->reset('movedIssue');
        $this->editingOrder = ! $this->editingOrder;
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
        $account = $this->account();
        $epic = $this->epic()->load([
            'project', 'author', 'milestones', 'runOrder.milestone', 'leftOut.milestone',
            ...array_map(fn (string $relation): string => "leftOut.{$relation}", EpicIssue::STANDING),
            'latestRun.author', 'latestRun.entries:id,run_id,outcome',
        ]);
        $order = RunOrder::of($epic);

        return view('livewire.epics.show-epic', [
            'mayChange' => $this->user()->can('contribute', $account),
            'epic' => $epic,
            'order' => $order,
            'leftOut' => $epic->leftOut->groupBy('left_out_reason'),
            'milestoneRows' => $epic->runOrder->concat($epic->leftOut)->groupBy('milestone_id'),
            'statuses' => EpicStatus::cases(),
            'parts' => [
                'outcome' => [__('Outcome'), __('Add the outcome')],
                'done_means' => [__('Done means'), __('Add what done means')],
                'not_included' => [__('Not included'), __('Add what is not included')],
                'after_run' => [__('After the run'), __('Add what comes after the run')],
            ],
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
