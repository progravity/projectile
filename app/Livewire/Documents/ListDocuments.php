<?php

namespace App\Livewire\Documents;

use App\Actions\Documents\CreateDocument;
use App\Livewire\Concerns\ActsInProject;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Every document of a project.
 */
class ListDocuments extends Component
{
    use ActsInProject;

    /** @var array<string, mixed> */
    public array $documentForm = ['title' => ''];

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
        $project = $this->project();

        return view('livewire.documents.list-documents', [
            'account' => $this->account(),
            'project' => $project,
            'documents' => $project->documents()->select(['id', 'public_id', 'title', 'is_featured'])
                ->orderBy('title')->orderBy('id')->get(),
        ])->title(__('Documents of :project', ['project' => $project->name]))
            ->layoutData(['project' => $project, 'section' => 'documents']);
    }
}
