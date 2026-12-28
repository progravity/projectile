<?php

namespace App\Livewire\Projects;

use App\Actions\Documents\CreateDocument;
use App\Actions\Projects\CreateProject;
use App\Livewire\Concerns\ActsInAccount;
use App\Support\WaitingOnYou;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Projects')]
class ListProjects extends Component
{
    use ActsInAccount;

    /** @var array<string, mixed> */
    public array $projectForm = ['name' => '', 'prefix' => '', 'description' => ''];

    /** @var array<string, mixed> */
    public array $documentForm = ['title' => ''];

    public function createProject(CreateProject $createProject): void
    {
        $project = $this->change(
            fn () => $createProject->handle($this->account(), $this->projectForm),
            'projectForm',
        );

        $this->redirectRoute('projects.show', $project->prefix, navigate: true);
    }

    public function createDocument(CreateDocument $createDocument): void
    {
        $document = $this->change(
            fn () => $createDocument->handle($this->account(), $this->user(), $this->documentForm),
            'documentForm',
        );

        $this->redirectRoute('documents.show', $document, navigate: true);
    }

    public function render(): View
    {
        $account = $this->account();

        return view('livewire.projects.list-projects', [
            'account' => $account,
            'waiting' => WaitingOnYou::counts($account),
            'projects' => $account->projects()->select(['id', 'name', 'prefix'])
                ->with('nextStep')->orderBy('name')->orderBy('id')->get(),
            'documents' => $account->documents()->whereNull('project_id')
                ->select(['id', 'public_id', 'title', 'is_featured'])->orderBy('title')->orderBy('id')->get(),
        ]);
    }
}
