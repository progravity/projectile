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

    /** @var array<string, mixed> Integration names, by public ID. */
    public array $names = [];

    /** @var array<string, mixed> Integration roles, by public ID. */
    public array $roles = [];

    /** @var array<string, mixed> Fixed models, by public ID. */
    public array $models = [];

    /** @var array<string, mixed> */
    public array $integrationForm = ['name' => '', 'role' => IntegrationRole::Builder->value, 'model' => ''];

    public function mount(): void
    {
        foreach ($this->account()->integrations as $integration) {
            $this->remember($integration);
        }
    }

    public function create(CreateIntegration $createIntegration): void
    {
        $integration = $this->change(
            fn () => $createIntegration->handle($this->account(), $this->integrationForm),
            'integrationForm',
            'manage',
        );

        $this->remember($integration);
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

    public function setRole(string $integrationId, SetIntegrationRole $setRole): void
    {
        $integration = $this->integration($integrationId);

        $this->change(
            fn () => $setRole->handle($integration, ['role' => $this->roles[$integrationId] ?? null]),
            "roles.{$integrationId}",
            'manage',
        );

        Flux::toast(variant: 'success', text: __('Role changed.'));
    }

    public function setModel(string $integrationId, SetIntegrationModel $setModel): void
    {
        $integration = $this->integration($integrationId);

        $this->change(
            fn () => $setModel->handle($integration, ['model' => $this->models[$integrationId] ?? null]),
            "models.{$integrationId}",
            'manage',
        );

        Flux::toast(variant: 'success', text: __('Fixed model changed.'));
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

    /**
     * Fill in the fields that change an integration.
     */
    private function remember(Integration $integration): void
    {
        $this->names[$integration->public_id] = $integration->name;
        $this->roles[$integration->public_id] = $integration->role->value;
        $this->models[$integration->public_id] = $integration->model ?? '';
    }

    private function integration(string $integrationId): Integration
    {
        return $this->account()->integrations()->where('public_id', $integrationId)->firstOrFail();
    }
}
