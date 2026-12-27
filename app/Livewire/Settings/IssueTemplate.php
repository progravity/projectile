<?php

namespace App\Livewire\Settings;

use App\Actions\Accounts\ChangeIssueTemplate;
use App\Livewire\Concerns\ActsInAccount;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Issue template')]
class IssueTemplate extends Component
{
    use ActsInAccount;

    /** @var array<string, mixed> The headings are one to a line. */
    public array $templateForm = ['template' => '', 'headings' => ''];

    public function mount(): void
    {
        $account = $this->account();

        $this->templateForm = [
            'template' => $account->issue_template,
            'headings' => implode("\n", $account->issue_headings ?? []),
        ];
    }

    public function save(ChangeIssueTemplate $changeTemplate): void
    {
        $headings = $this->templateForm['headings'] ?? '';

        $this->change(fn () => $changeTemplate->handle($this->account(), [
            'template' => $this->templateForm['template'] ?? null,
            'headings' => Str::of(is_string($headings) ? $headings : '')->split('/\R/u')
                ->map(fn (string $line): string => trim($line, " \t#"))->filter()->values()->all(),
        ]), 'templateForm', 'manage');

        Flux::toast(variant: 'success', text: __('Issue template saved.'));
    }

    public function render(): View
    {
        return view('livewire.settings.issue-template', ['account' => $this->account()]);
    }
}
