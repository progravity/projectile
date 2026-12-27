<?php

namespace App\Livewire\Projects;

use App\Actions\Documents\CreateDocument;
use App\Actions\Epics\CreateEpic;
use App\Actions\FollowUps\CloseFollowUp;
use App\Actions\FollowUps\TurnFollowUpIntoIssue;
use App\Actions\PickUp\TickPickUpStep;
use App\Actions\PickUp\WritePickUp;
use App\Livewire\Concerns\ActsInProject;
use App\Models\Epic;
use App\Models\FollowUp;
use App\Models\PickUpStep;
use App\Support\WaitingOnYou;
use Flux\Flux;
use Illuminate\Contracts\View\View;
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

    /** @var array<string, mixed> */
    public array $epicForm = ['name' => '', 'summary' => ''];

    /** @var array<string, mixed> */
    public array $documentForm = ['title' => ''];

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

    public function createEpic(CreateEpic $createEpic): void
    {
        $epic = $this->change(
            fn () => $createEpic->handle($this->project(), $this->user(), $this->epicForm),
            'epicForm',
        );

        $this->redirectRoute('epics.show', $epic, navigate: true);
    }

    public function createDocument(CreateDocument $createDocument): void
    {
        $document = $this->change(
            fn () => $createDocument->handle($this->project(), $this->user(), $this->documentForm),
            'documentForm',
        );

        $this->redirectRoute('documents.show', $document, navigate: true);
    }

    public function render(): View
    {
        $project = $this->project()->load(['account', 'domains', 'pickUpList.author', 'pickUpSteps']);
        $documents = $project->documents()->select(['id', 'public_id', 'title', 'is_featured'])
            ->orderBy('title')->orderBy('id')->get();

        return view('livewire.projects.show-project', [
            'account' => $this->account(),
            'project' => $project,
            'nextUp' => $project->nextUp(),
            'waiting' => WaitingOnYou::in($project),
            'epics' => $project->epics()
                ->select(['id', 'public_id', 'project_id', 'name', 'summary', 'status'])
                ->with(Epic::PROGRESS)
                ->orderByDesc('id')->get(),
            'latestRun' => $project->runs()->with(['author', 'epic', 'issue.project', 'entries'])->latest('id')->first(),
            'documents' => $documents,
            'featured' => $documents->where('is_featured', true),
        ])->title($project->name);
    }

    private function followUp(string $followUpId): FollowUp
    {
        return $this->project()->followUps()->where('public_id', $followUpId)->firstOrFail();
    }
}
