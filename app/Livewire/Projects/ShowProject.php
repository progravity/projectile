<?php

namespace App\Livewire\Projects;

use App\Actions\FollowUps\CloseFollowUp;
use App\Actions\FollowUps\TurnFollowUpIntoIssue;
use App\Actions\PickUp\TickPickUpStep;
use App\Actions\PickUp\WritePickUp;
use App\Enums\EpicStatus;
use App\Livewire\Concerns\ActsInProject;
use App\Models\Epic;
use App\Models\EpicIssue;
use App\Models\FollowUp;
use App\Models\PickUpStep;
use App\Models\Project;
use App\Models\RunEntry;
use App\Support\WaitingOnYou;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;

/**
 * A project's home page: what to do next, and what waits on a person.
 */
class ShowProject extends Component
{
    use ActsInProject;

    public bool $editingPickUp = false;

    /** @var array<array-key, mixed> The steps being edited, in order. */
    public array $steps = [];

    /** @var array<array-key, mixed> The groups of Waiting on you that show every row. */
    public array $wholeGroups = [];

    public function editPickUp(): void
    {
        $this->steps = $this->project()->pickUpSteps
            ->map(fn (PickUpStep $step): array => $step->only(['text', 'command', 'is_done']))->all();

        if ($this->steps === []) {
            $this->addStep();
        }

        $this->editingPickUp = true;
    }

    public function cancelPickUp(): void
    {
        $this->resetErrorBag();
        $this->editingPickUp = false;
    }

    public function addStep(): void
    {
        $this->steps[] = ['text' => '', 'command' => '', 'is_done' => false];
    }

    public function removeStep(int $place): void
    {
        unset($this->steps[$place]);
        $this->steps = array_values($this->steps);
    }

    /**
     * Move a step one place up.
     */
    public function raiseStep(int $place): void
    {
        if (isset($this->steps[$place], $this->steps[$place - 1])) {
            [$this->steps[$place - 1], $this->steps[$place]] = [$this->steps[$place], $this->steps[$place - 1]];
        }
    }

    public function savePickUp(WritePickUp $writePickUp): void
    {
        $this->change(fn () => $writePickUp->handle($this->project(), $this->user(), ['steps' => $this->steps]));
        $this->editingPickUp = false;
    }

    public function tickStep(string $stepId, bool $done, TickPickUpStep $tickStep): void
    {
        $step = $this->project()->pickUpSteps()->where('public_id', $stepId)->firstOrFail();

        $this->change(fn () => $tickStep->handle($step, $done));
    }

    public function closeFollowUp(string $followUpId, CloseFollowUp $closeFollowUp): void
    {
        $this->change(fn () => $closeFollowUp->handle($this->followUp($followUpId)));
    }

    public function turnIntoIssue(string $followUpId, TurnFollowUpIntoIssue $turnIntoIssue): void
    {
        $issue = $this->change(fn () => $turnIntoIssue->handle($this->followUp($followUpId), $this->user()));

        Flux::toast(variant: 'success', text: __('Created :issue from the follow-up.', ['issue' => $issue->identifier()]));
    }

    /**
     * Show every row of a group in Waiting on you.
     */
    public function showAll(string $group): void
    {
        $this->wholeGroups[] = $group;
    }

    public function render(): View
    {
        $project = $this->project()->load(['account', 'domains', 'pickUpList.author', 'pickUpSteps']);
        $latestRun = $project->runs()->with(['author', 'epic', 'issue.project', 'entries'])->latest('id')->first();
        [$inProgress, $planned] = $this->currentEpics($project);

        return view('livewire.projects.show-project', [
            'account' => $this->account(),
            'project' => $project,
            'currentStep' => $project->pickUpSteps->firstWhere('is_done', false),
            'waiting' => WaitingOnYou::in($project),
            'inProgress' => $inProgress,
            'epics' => $inProgress->concat($planned),
            'epicCount' => $project->epics()->count(),
            'latestRun' => $latestRun,
            'outcomes' => $latestRun?->entries->countBy(fn (RunEntry $entry): string => $entry->outcome?->label() ?? __('No outcome yet')) ?? collect(),
            'featured' => $project->documents()->select(['id', 'public_id', 'title'])
                ->where('is_featured', true)->orderBy('title')->orderBy('id')->get(),
        ])->title($project->name)->layoutData(['project' => $project, 'section' => 'home']);
    }

    /**
     * The epics in progress and the planned ones, oldest first.
     *
     * @return array{Collection<int, Epic>, Collection<int, Epic>}
     */
    private function currentEpics(Project $project): array
    {
        $epics = $project->epics()->select(['id', 'public_id', 'project_id', 'name', 'status'])
            ->whereIn('status', [EpicStatus::InProgress, EpicStatus::Planned])
            ->orderBy('id')->get();
        [$inProgress, $planned] = $epics->partition(fn (Epic $epic): bool => $epic->status === EpicStatus::InProgress);

        // The run order of an epic in progress is listed too, so it needs more.
        $inProgress->load([
            ...array_map(fn (string $relation): string => "runOrder.{$relation}", EpicIssue::STANDING),
            ...Epic::HEALTH,
        ]);
        $planned->load(Epic::PROGRESS);

        return [$inProgress, $planned];
    }

    private function followUp(string $followUpId): FollowUp
    {
        return $this->project()->followUps()->where('public_id', $followUpId)->firstOrFail();
    }
}
