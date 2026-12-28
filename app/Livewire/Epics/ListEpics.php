<?php

namespace App\Livewire\Epics;

use App\Actions\Epics\CreateEpic;
use App\Livewire\Concerns\ActsInProject;
use App\Models\Epic;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Every epic of a project, newest first.
 */
class ListEpics extends Component
{
    use ActsInProject;

    /** @var array<string, mixed> */
    public array $epicForm = ['name' => '', 'summary' => ''];

    public function createEpic(CreateEpic $createEpic): void
    {
        $epic = $this->change(
            fn () => $createEpic->handle($this->project(), $this->user(), $this->epicForm),
            'epicForm',
        );

        $this->redirectRoute('epics.show', $epic, navigate: true);
    }

    public function render(): View
    {
        $project = $this->project();

        return view('livewire.epics.list-epics', [
            'account' => $this->account(),
            'project' => $project,
            'epics' => $project->epics()
                ->select(['id', 'public_id', 'project_id', 'name', 'summary', 'status'])
                ->with(Epic::PROGRESS)
                ->orderByDesc('id')->get(),
        ])->title(__('Epics of :project', ['project' => $project->name]))
            ->layoutData(['project' => $project, 'section' => 'epics']);
    }
}
