<?php

namespace App\Livewire\Settings;

use App\Actions\Integrations\CreateIntegration;
use App\Actions\Integrations\RenameIntegration;
use App\Actions\Integrations\SetIntegrationModel;
use App\Actions\Integrations\SetIntegrationRole;
use App\Actions\Integrations\SwitchIntegration;
use App\Enums\IntegrationRole;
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

    /** The public ID of the integration being edited, or empty. */
    public string $editing = '';

    /** @var array<string, mixed> The integration being edited. */
    public array $editForm = ['name' => '', 'role' => '', 'model' => ''];

    /** @var array<string, mixed> */
    public array $integrationForm = ['name' => '', 'role' => IntegrationRole::Builder->value, 'model' => ''];

    public function create(CreateIntegration $createIntegration): void
    {
        $this->change(
            fn () => $createIntegration->handle($this->account(), $this->integrationForm),
            'integrationForm',
            'manage',
        );

        $this->reset('integrationForm');
    }

    public function edit(string $integrationId): void
    {
        $integration = $this->integration($integrationId);

        $this->resetErrorBag();
        $this->editing = $integration->public_id;
        $this->editForm = ['name' => $integration->name, 'role' => $integration->role->value, 'model' => $integration->model ?? ''];
    }

    public function cancelEdit(): void
    {
        $this->resetErrorBag();
        $this->reset('editing', 'editForm');
    }

    /**
     * Save the integration being edited: all of it, or none if a part is refused.
     */
    public function save(RenameIntegration $rename, SetIntegrationRole $setRole, SetIntegrationModel $setModel): void
    {
        $integration = $this->integration($this->editing);

        $this->change(function () use ($integration, $rename, $setRole, $setModel): void {
            $rename->handle($integration, ['name' => $this->editForm['name'] ?? null]);
            $setRole->handle($integration, ['role' => $this->editForm['role'] ?? null]);
            $setModel->handle($integration, ['model' => $this->editForm['model'] ?? null]);
        }, 'editForm', 'manage');

        $this->reset('editing', 'editForm');
        Flux::toast(variant: 'success', text: __('Integration saved.'));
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
            'integrationRoles' => IntegrationRole::cases(),
            'address' => url('/mcp'),
        ]);
    }

    private function integration(string $integrationId): Integration
    {
        return $this->account()->integrations()->where('public_id', $integrationId)->firstOrFail();
    }
}
