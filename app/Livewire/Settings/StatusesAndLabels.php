<?php

namespace App\Livewire\Settings;

use App\Actions\Labels\CreateLabel;
use App\Actions\Statuses\RenameStatus;
use App\Livewire\Concerns\ActsInAccount;
use App\Models\Status;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Statuses and labels')]
class StatusesAndLabels extends Component
{
    use ActsInAccount;

    /** @var array<string, mixed> Status names, by kind. */
    public array $statusNames = [];

    /** @var array<string, mixed> */
    public array $labelForm = ['name' => '', 'group' => ''];

    public function mount(): void
    {
        $this->statusNames = $this->account()->statuses
            ->mapWithKeys(fn (Status $status): array => [$status->kind->value => $status->name])->all();
    }

    public function renameStatus(string $kind, RenameStatus $renameStatus): void
    {
        $status = $this->account()->statuses()->where('kind', $kind)->firstOrFail();

        $this->change(
            fn () => $renameStatus->handle($status, ['name' => $this->statusNames[$kind] ?? null]),
            "statusNames.{$kind}",
            'manage',
        );

        Flux::toast(variant: 'success', text: __('Status renamed.'));
    }

    public function createLabel(CreateLabel $createLabel): void
    {
        $this->change(
            fn () => $createLabel->handle($this->account(), $this->labelForm),
            'labelForm',
            'manage',
        );

        $this->reset('labelForm');
    }

    public function render(): View
    {
        $account = $this->account();

        return view('livewire.settings.statuses-and-labels', [
            'account' => $account,
            'statuses' => $account->statuses,
            'labelGroups' => $account->labels->groupBy(fn ($label) => $label->group ?? ''),
        ]);
    }
}
