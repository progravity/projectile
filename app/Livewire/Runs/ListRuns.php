<?php

namespace App\Livewire\Runs;

use App\Livewire\Concerns\ActsInProject;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Every run of a project, or of one of its epics, newest first.
 */
class ListRuns extends Component
{
    use ActsInProject;
    use WithPagination;

    /** The public ID of the only epic to list runs of, or empty. */
    #[Url(as: 'epic')]
    public string $epicId = '';

    private const int PER_PAGE = 50;

    public function render(): View
    {
        $project = $this->project();
        $epic = $this->epicId === '' ? null : $project->epics()->where('public_id', $this->epicId)->firstOrFail();

        return view('livewire.runs.list-runs', [
            'project' => $project,
            'epic' => $epic,
            'runs' => ($epic ?? $project)->runs()->with(['author', 'epic:id,name', 'issue.project:id,prefix'])
                ->withCount('entries')->latest('id')->paginate(self::PER_PAGE),
        ])->title(__('Runs of :subject', ['subject' => $epic->name ?? $project->name]))
            ->layoutData(['project' => $project, 'section' => 'runs']);
    }
}
