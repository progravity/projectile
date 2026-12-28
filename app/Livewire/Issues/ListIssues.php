<?php

namespace App\Livewire\Issues;

use App\Actions\Issues\CreateIssue;
use App\Livewire\Concerns\ActsInProject;
use App\Models\Issue;
use App\Models\Project;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ListIssues extends Component
{
    use ActsInProject;
    use WithPagination;

    #[Url]
    public string $status = '';

    #[Url]
    public string $label = '';

    #[Url]
    public string $domain = '';

    /** Empty for every issue, or "yes" or "no". */
    #[Url]
    public string $ready = '';

    /** @var array<string, mixed> The description starts as the account's template. */
    public array $issueForm = ['title' => '', 'description' => ''];

    public function mount(): void
    {
        $this->issueForm['description'] = $this->account()->issue_template ?? '';
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'label', 'domain', 'ready'], true)) {
            $this->resetPage();
        }
    }

    public function createIssue(CreateIssue $createIssue): void
    {
        $issue = $this->change(
            fn () => $createIssue->handle($this->project(), $this->user(), $this->issueForm),
            'issueForm',
        );

        $this->redirectRoute('issues.show', $issue->identifier(), navigate: true);
    }

    public function render(): View
    {
        $account = $this->account();
        $project = $this->project();

        return view('livewire.issues.list-issues', [
            'account' => $account,
            'project' => $project,
            'domains' => $project->domains,
            'statuses' => $account->statuses,
            'labels' => $account->labels,
            'issues' => $this->issues($project),
        ])->title(__('Issues in :project', ['project' => $project->name]))
            ->layoutData(['project' => $project, 'section' => 'issues']);
    }

    /**
     * @return LengthAwarePaginator<int, Issue>
     */
    private function issues(Project $project): LengthAwarePaginator
    {
        return $project->issues()
            ->select(['id', 'project_id', 'number', 'title', 'status_id', 'domain_id', 'is_ready'])
            ->with(['project:id,prefix', 'status', 'domain', 'labels'])
            ->when($this->status !== '', fn (Builder $issues) => $issues
                ->whereHas('status', fn (Builder $status) => $status->where('kind', $this->status)))
            ->when($this->label !== '', fn (Builder $issues) => $issues
                ->whereHas('labels', fn (Builder $label) => $label->where('public_id', $this->label)))
            ->when($this->domain !== '', fn (Builder $issues) => $issues
                ->whereHas('domain', fn (Builder $domain) => $domain->where('public_id', $this->domain)))
            ->when($this->ready !== '', fn (Builder $issues) => $issues->where('is_ready', $this->ready === 'yes'))
            ->orderByDesc('number')
            ->paginate(50);
    }
}
