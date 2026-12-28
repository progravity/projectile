<?php

namespace App\Livewire\Documents;

use App\Actions\Documents\FeatureDocument;
use App\Actions\Documents\UpdateDocument;
use App\Livewire\Concerns\ActsInAccount;
use App\Models\Document;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ShowDocument extends Component
{
    use ActsInAccount;

    #[Locked]
    public string $documentId = '';

    public bool $editing = false;

    /** @var array<string, mixed> */
    public array $documentForm = ['title' => '', 'body' => ''];

    public function mount(string $documentId): void
    {
        $this->documentId = $documentId;
        $this->document();
    }

    public function edit(): void
    {
        $this->documentForm = $this->document()->only(['title', 'body']);
        $this->editing = true;
    }

    public function cancelEdit(): void
    {
        $this->resetErrorBag();
        $this->editing = false;
    }

    public function save(UpdateDocument $updateDocument): void
    {
        $this->change(fn () => $updateDocument->handle($this->document(), $this->documentForm), 'documentForm');

        $this->editing = false;
    }

    public function feature(bool $featured, FeatureDocument $featureDocument): void
    {
        $this->change(fn () => $featureDocument->handle($this->document(), $featured));
    }

    public function render(): View
    {
        $document = $this->document()->load(['project', 'author']);

        return view('livewire.documents.show-document', [
            'mayChange' => $this->user()->can('contribute', $this->account()),
            'document' => $document,
        ])->title($document->title)->layoutData(['project' => $document->project, 'section' => 'documents']);
    }

    private function document(): Document
    {
        return $this->account()->documents()->where('public_id', $this->documentId)->firstOrFail();
    }
}
