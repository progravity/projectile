<?php

namespace App\Livewire\Settings;

use App\Actions\Integrations\CreateIntegration;
use App\Actions\Integrations\RenameIntegration;
use App\Actions\Integrations\SwitchIntegration;
use App\Livewire\Concerns\ActsInAccount;
use App\Models\Integration;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Integrations')]
class Integrations extends Component
{
    use ActsInAccount;

    /** @var array<string, mixed> Integration names, by public ID. */
    public array $names = [];

    /** @var array<string, mixed> */
    public array $integrationForm = ['name' => ''];

    public function mount(): void
    {
        $this->names = $this->account()->integrations()->pluck('name', 'public_id')->all();
    }

    public function create(CreateIntegration $createIntegration): void
    {
        $integration = $this->change(
            fn () => $createIntegration->handle($this->account(), $this->integrationForm),
            'integrationForm',
            'manage',
        );

        $this->names[$integration->public_id] = $integration->name;
        $this->reset('integrationForm');
    }

    public function rename(string $integrationId, RenameIntegration $renameIntegration): void
    {
        $integration = $this->integration($integrationId);

        $this->change(
            fn () => $renameIntegration->handle($integration, ['name' => $this->names[$integrationId] ?? null]),
            "names.{$integrationId}",
            'manage',
        );

        Flux::toast(variant: 'success', text: __('Integration renamed.'));
    }

    public function switch(string $integrationId, bool $on, SwitchIntegration $switchIntegration): void
    {
        $integration = $this->integration($integrationId);

        $this->change(fn () => $switchIntegration->handle($integration, $on), ability: 'manage');
    }

    public function render(): View
    {
        $account = $this->account();

        return view('livewire.settings.integrations', [
            'account' => $account,
            'integrations' => $account->integrations()->orderBy('name')->get(),
            'address' => url('/mcp'),
        ]);
    }

    private function integration(string $integrationId): Integration
    {
        return $this->account()->integrations()->where('public_id', $integrationId)->firstOrFail();
    }
}
