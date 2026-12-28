<?php

namespace App\Livewire\Shell;

use App\Enums\EpicStatus;
use App\Livewire\Concerns\ActsInAccount;
use App\Models\Epic;
use App\Models\Project;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The projects in the left sidebar, with the pages of the one being viewed.
 */
class Sidebar extends Component
{
    use ActsInAccount;

    private const int EPICS_SHOWN = 5;

    /** The prefix of the project being viewed, or empty. */
    #[Locked]
    public string $prefix = '';

    /** The page being viewed, such as "issues". */
    #[Locked]
    public string $section = '';

    /** The epic being viewed, or empty. */
    #[Locked]
    public string $epicId = '';

    public function mount(?Project $project = null, ?string $section = null, ?Epic $epic = null): void
    {
        $this->prefix = $project->prefix ?? '';
        $this->section = $section ?? '';
        $this->epicId = $epic->public_id ?? '';
    }

    /**
     * Show the names and counts again after a page changed something.
     */
    #[On('account-changed')]
    public function refresh(): void {}

    public function render(): View
    {
        // The profile page also opens for a user who has no account.
        $account = $this->user()->currentAccount === null ? null : $this->account();
        $projects = $account?->projects()->select(['id', 'account_id', 'name', 'prefix'])
            ->orderBy('name')->orderBy('id')->get() ?? new Collection;
        $current = $projects->firstWhere('prefix', $this->prefix);

        return view('livewire.shell.sidebar', [
            'account' => $account,
            'projects' => $projects,
            'current' => $current,
            'pages' => $current === null ? [] : [
                'home' => [__('Home'), route('projects.show', $current->prefix)],
                'issues' => [__('Issues'), route('projects.issues', $current->prefix)],
                'epics' => [__('Epics'), route('projects.epics', $current->prefix)],
                'runs' => [__('Runs'), route('projects.runs', $current->prefix)],
                'follow-ups' => [__('Follow-ups'), route('projects.follow-ups', $current->prefix)],
                'documents' => [__('Documents'), route('projects.documents', $current->prefix)],
            ],
            'openFollowUps' => $current?->followUps()->open()->count() ?? 0,
            ...$this->epicsOf($current),
        ]);
    }

    /**
     * The epics in progress, then the planned ones, and how many more there are.
     *
     * @return array{epics: Collection<int, Epic>, moreEpics: int}
     */
    private function epicsOf(?Project $project): array
    {
        if ($project === null) {
            return ['epics' => new Collection, 'moreEpics' => 0];
        }

        $epics = $project->epics()->select(['id', 'public_id', 'name', 'status'])
            ->whereIn('status', [EpicStatus::InProgress, EpicStatus::Planned])
            ->orderByRaw('case when status = ? then 0 else 1 end', [EpicStatus::InProgress->value])
            ->orderBy('id')->limit(self::EPICS_SHOWN)->get();

        return ['epics' => $epics, 'moreEpics' => $project->epics()->count() - $epics->count()];
    }
}
