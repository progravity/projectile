<?php

namespace App\Livewire\Runs;

use App\Livewire\Concerns\ActsInProject;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Every run of a project, newest first.
 */
class ListRuns extends Component
{
    use ActsInProject;
    use WithPagination;

    private const int PER_PAGE = 50;

    public function render(): View
    {
        $project = $this->project();

        return view('livewire.runs.list-runs', [
            'project' => $project,
            'runs' => $project->runs()->with(['author', 'epic:id,name', 'issue.project:id,prefix'])
                ->withCount('entries')->latest('id')->paginate(self::PER_PAGE),
        ])->title(__('Runs of :project', ['project' => $project->name]))
            ->layoutData(['project' => $project, 'section' => 'runs']);
    }
}
