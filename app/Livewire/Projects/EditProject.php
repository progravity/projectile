<?php

namespace App\Livewire\Projects;

use App\Actions\Projects\AddDomain;
use App\Actions\Projects\RemoveDomain;
use App\Actions\Projects\RenameDomain;
use App\Actions\Projects\UpdateProject;
use App\Actions\WorkflowFacts\SetWorkflowFacts;
use App\Enums\WorkflowFact;
use App\Livewire\Concerns\ActsInProject;
use App\Models\Domain;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class EditProject extends Component
{
    use ActsInProject;

    /** @var array<string, mixed> */
    public array $projectForm = ['name' => '', 'prefix' => '', 'description' => ''];

    /** @var array<string, mixed> */
    public array $domainForm = ['name' => ''];

    /** @var array<string, mixed> Domain names, by public ID. */
    public array $domainNames = [];

    /** @var array<string, mixed> The project's own workflow facts. */
    public array $facts = [];

    public function mount(): void
    {
        $this->authorize('contribute', $this->account());
        $project = $this->project();

        $this->projectForm = $project->only(['name', 'prefix', 'description']);
        $this->domainNames = $project->domains->pluck('name', 'public_id')->all();

        foreach (WorkflowFact::cases() as $fact) {
            $this->facts[$fact->value] = $project->workflow_facts[$fact->value] ?? '';
        }
    }

    public function save(UpdateProject $updateProject): void
    {
        $project = $this->change(
            fn () => $updateProject->handle($this->project(), $this->projectForm),
            'projectForm',
        );

        $this->redirectRoute('projects.show', $project->prefix, navigate: true);
    }

    public function saveFacts(SetWorkflowFacts $setFacts): void
    {
        $this->change(fn () => $setFacts->handle($this->project(), $this->facts), 'facts');

        Flux::toast(variant: 'success', text: __('Workflow facts saved.'));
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

    /**
     * Save every domain name, or none if one is refused.
     */
    public function saveDomains(RenameDomain $renameDomain): void
    {
        DB::transaction(function () use ($renameDomain): void {
            foreach ($this->project()->domains as $domain) {
                $this->change(
                    fn () => $renameDomain->handle($domain, ['name' => $this->domainNames[$domain->public_id] ?? null]),
                    "domainNames.{$domain->public_id}",
                );
            }
        });

        Flux::toast(variant: 'success', text: __('Domains saved.'));
    }

    public function removeDomain(string $domainId, RemoveDomain $removeDomain): void
    {
        $domain = $this->domain($domainId);

        $this->change(fn () => $removeDomain->handle($domain));
        unset($this->domainNames[$domainId]);
    }

    public function render(): View
    {
        $project = $this->project();

        return view('livewire.projects.edit-project', [
            'project' => $project,
            'domains' => $project->domains,
            'inherited' => $this->account()->workflow_facts ?? [],
        ])->title(__('Edit :project', ['project' => $project->name]))
            ->layoutData(['project' => $project, 'section' => '']);
    }

    private function domain(string $domainId): Domain
    {
        return $this->project()->domains()->where('public_id', $domainId)->firstOrFail();
    }
}
