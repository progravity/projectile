<?php

namespace App\Livewire\Projects;

use App\Actions\Documents\CreateDocument;
use App\Actions\Epics\CreateEpic;
use App\Actions\Issues\CreateIssue;
use App\Actions\Projects\AddDomain;
use App\Actions\Projects\RemoveDomain;
use App\Actions\Projects\RenameDomain;
use App\Actions\Projects\UpdateProject;
use App\Livewire\Concerns\ActsInAccount;
use App\Models\Issue;
use App\Models\Project;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ShowProject extends Component
{
    use ActsInAccount;
    use WithPagination;

    #[Locked]
    public string $prefix = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $label = '';

    #[Url]
    public string $domain = '';

    /** Empty for every issue, or "yes" or "no". */
    #[Url]
    public string $ready = '';

    public bool $editing = false;

    /** @var array<string, mixed> */
    public array $projectForm = ['name' => '', 'prefix' => '', 'description' => ''];

    /** @var array<string, mixed> */
    public array $domainForm = ['name' => ''];

    /** @var array<string, mixed> Domain names being edited, by public ID. */
    public array $domainNames = [];

    /** @var array<string, mixed> */
    public array $epicForm = ['name' => '', 'summary' => ''];

    /** @var array<string, mixed> */
    public array $issueForm = ['title' => '', 'description' => ''];

    /** @var array<string, mixed> */
    public array $documentForm = ['title' => ''];

    public function mount(string $prefix): void
    {
        $this->prefix = Str::upper($prefix);
        $this->project();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'label', 'domain', 'ready'], true)) {
            $this->resetPage();
        }
    }

    public function edit(): void
    {
        $project = $this->project();

        $this->projectForm = $project->only(['name', 'prefix', 'description']);
        $this->domainNames = $project->domains->pluck('name', 'public_id')->all();
        $this->editing = true;
    }

    public function cancelEdit(): void
    {
        $this->resetErrorBag();
        $this->editing = false;
    }

    public function save(UpdateProject $updateProject): void
    {
        $project = $this->change(
            fn () => $updateProject->handle($this->project(), $this->projectForm),
            'projectForm',
        );

        $this->editing = false;

        if ($project->prefix !== $this->prefix) {
            $this->redirectRoute('projects.show', $project->prefix, navigate: true);
        }
    }

    public function addDomain(AddDomain $addDomain): void
    {
        $domain = $this->change(
            fn () => $addDomain->handle($this->project(), $this->domainForm),
            'domainForm',
        );

        $this->domainNames[$domain->public_id] = $domain->name;
        $this->reset('domainForm');
    }

    public function renameDomain(string $domainId, RenameDomain $renameDomain): void
    {
        $domain = $this->project()->domains()->where('public_id', $domainId)->firstOrFail();

        $this->change(
            fn () => $renameDomain->handle($domain, ['name' => $this->domainNames[$domainId] ?? null]),
            "domainNames.{$domainId}",
        );
    }

    public function removeDomain(string $domainId, RemoveDomain $removeDomain): void
    {
        $domain = $this->project()->domains()->where('public_id', $domainId)->firstOrFail();

        $this->change(fn () => $removeDomain->handle($domain));

        unset($this->domainNames[$domainId]);
    }

    public function createEpic(CreateEpic $createEpic): void
    {
        $epic = $this->change(
            fn () => $createEpic->handle($this->project(), $this->user(), $this->epicForm),
            'epicForm',
        );

        $this->redirectRoute('epics.show', $epic, navigate: true);
    }

    public function createIssue(CreateIssue $createIssue): void
    {
        $issue = $this->change(
            fn () => $createIssue->handle($this->project(), $this->user(), $this->issueForm),
            'issueForm',
        );

        $this->redirectRoute('issues.show', $issue->identifier(), navigate: true);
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
        $account = $this->account();
        $project = $this->project();

        return view('livewire.projects.show-project', [
            'account' => $account,
            'project' => $project,
            'domains' => $project->domains,
            'epics' => $project->epics()
                ->select(['id', 'public_id', 'project_id', 'name', 'summary', 'status'])
                ->with([
                    'runOrder.issue:id,status_id', 'runOrder.issue.status',
                    'runOrder.issue.latestRunEntry:id,issue_id,checks_passed',
                    'latestRun:id,epic_id,result,left_rows_waiting', 'latestRun.entries:id,run_id,outcome',
                ])
                ->orderByDesc('id')->get(),
            'documents' => $project->documents()->select(['id', 'public_id', 'title'])
                ->orderBy('title')->orderBy('id')->get(),
            'statuses' => $account->statuses,
            'labels' => $account->labels,
            'issues' => $this->issues($project),
        ])->title($project->name);
    }

    private function project(): Project
    {
        return $this->account()->projects()->where('prefix', $this->prefix)->firstOrFail();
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
