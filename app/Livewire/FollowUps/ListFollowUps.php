<?php

namespace App\Livewire\FollowUps;

use App\Actions\FollowUps\AddFollowUp;
use App\Livewire\Concerns\ActsInProject;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Every follow-up of a project. Open ones are closed on the project's home
 * page.
 */
class ListFollowUps extends Component
{
    use ActsInProject;
    use WithPagination;

    /** "open", "closed", or empty for every follow-up. */
    #[Url]
    public string $state = 'open';

    /** @var array<string, mixed> */
    public array $followUpForm = ['text' => ''];

    public function updatedState(): void
    {
        $this->resetPage();
    }

    public function add(AddFollowUp $addFollowUp): void
    {
        $this->change(
            fn () => $addFollowUp->handle($this->project(), $this->user(), $this->followUpForm),
            'followUpForm',
        );

        $this->reset('followUpForm');
    }

    public function render(): View
    {
        $project = $this->project();

        return view('livewire.follow-ups.list-follow-ups', [
            'account' => $this->account(),
            'project' => $project,
            'followUps' => $project->followUps()
                ->with(['author', 'run', 'issue.project:id,prefix', 'becameIssue.project:id,prefix'])
                ->when($this->state === 'open', fn (Builder $query) => $query->whereNull('closed_at'))
                ->when($this->state === 'closed', fn (Builder $query) => $query->whereNotNull('closed_at'))
                ->orderByDesc('id')->paginate(50),
        ])->title(__('Follow-ups in :project', ['project' => $project->name]))
            ->layoutData(['project' => $project, 'section' => 'follow-ups']);
    }
}
