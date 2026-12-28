<?php

namespace App\Livewire\Runs;

use App\Livewire\Concerns\ActsInAccount;
use App\Models\Run;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Read only: a run is written through the actions, not on a page.
 */
class ShowRun extends Component
{
    use ActsInAccount;

    #[Locked]
    public string $runId = '';

    public function mount(string $runId): void
    {
        $this->runId = $runId;
        $this->run();
    }

    public function render(): View
    {
        $run = $this->run()->load([
            'project', 'epic', 'issue.project', 'author', 'entries.issue:id,project_id,number,title', 'entries.issue.project:id,prefix',
        ]);

        $title = __('Run on :subject, :date', [
            'subject' => $run->epic->name ?? $run->issue?->identifier(), 'date' => $run->started_at->format('M j, Y'),
        ]);

        return view('livewire.runs.show-run', ['run' => $run, 'title' => $title])->title($title)
            ->layoutData(['project' => $run->project, 'section' => 'runs']);
    }

    private function run(): Run
    {
        return $this->account()->runs()->where('public_id', $this->runId)->firstOrFail();
    }
}
