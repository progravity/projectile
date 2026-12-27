<?php

namespace App\Livewire\Settings;

use App\Actions\WorkflowFacts\SetWorkflowFacts;
use App\Enums\WorkflowFact;
use App\Livewire\Concerns\ActsInAccount;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Workflow facts')]
class WorkflowFacts extends Component
{
    use ActsInAccount;

    /** @var array<string, mixed> */
    public array $facts = [];

    public function mount(): void
    {
        $account = $this->account();

        foreach (WorkflowFact::cases() as $fact) {
            $this->facts[$fact->value] = $account->workflow_facts[$fact->value] ?? '';
        }
    }

    public function save(SetWorkflowFacts $setFacts): void
    {
        $this->change(fn () => $setFacts->handle($this->account(), $this->facts), 'facts', 'manage');

        Flux::toast(variant: 'success', text: __('Workflow facts saved.'));
    }

    public function render(): View
    {
        return view('livewire.settings.workflow-facts', ['account' => $this->account()]);
    }
}
