<x-page>
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('Integrations')" :subheading="__('The AI connections to :account', ['account' => $account->name])">
        <div class="space-y-10">
            <section class="space-y-6">
                @forelse ($integrations as $integration)
                    @php($id = $integration->public_id)
                    <article wire:key="integration-{{ $id }}" class="space-y-2">
                        <div class="flex items-center gap-2">
                            <h3 class="font-bold">{{ $integration->name }}</h3>
                            <flux:badge size="sm">{{ $integration->is_active ? __('On') : __('Off') }}</flux:badge>
                            <flux:badge size="sm">{{ $integration->role->label() }}</flux:badge>
                            @if ($integration->model)
                                <flux:text size="sm">{{ $integration->model }}</flux:text>
                            @endif
                        </div>
                        <flux:text size="sm">
                            @if ($integration->last_used_at)
                                {{ __('Last used') }}
                                <time datetime="{{ $integration->last_used_at->toIso8601String() }}" title="{{ $integration->last_used_at->toDayDateTimeString() }} UTC">{{ $integration->last_used_at->diffForHumans() }}</time>
                            @else
                                {{ __('Not used yet') }}
                            @endif
                        </flux:text>
                        @can('manage', $account)
                            <form wire:submit="rename('{{ $id }}')">
                                <div class="flex flex-wrap gap-2 [&>[data-flux-input]]:min-w-40 [&>[data-flux-input]]:flex-1">
                                    <flux:input wire:model="names.{{ $id }}" maxlength="50" :aria-label="__('Name for :integration', ['integration' => $integration->name])" />
                                    <flux:button type="submit">{{ __('Rename') }}</flux:button>
                                    @if ($integration->is_active)
                                        <flux:button type="button" wire:click="switch('{{ $id }}', false)" :aria-label="__('Switch off :integration', ['integration' => $integration->name])">{{ __('Switch off') }}</flux:button>
                                    @else
                                        <flux:button type="button" wire:click="switch('{{ $id }}', true)" :aria-label="__('Switch on :integration', ['integration' => $integration->name])">{{ __('Switch on') }}</flux:button>
                                    @endif
                                </div>
                                <flux:error name="names.{{ $id }}.name" />
                            </form>
                            <form wire:submit="setRole('{{ $id }}')">
                                <div class="flex flex-wrap gap-2 [&>[data-flux-input]]:min-w-40 [&>[data-flux-input]]:flex-1">
                                    <flux:select wire:model="roles.{{ $id }}" :aria-label="__('Role of :integration', ['integration' => $integration->name])">
                                        @foreach ($integrationRoles as $role)
                                            <flux:select.option :value="$role->value">{{ $role->label() }}</flux:select.option>
                                        @endforeach
                                    </flux:select>
                                    <flux:button type="submit">{{ __('Set role') }}</flux:button>
                                </div>
                                <flux:error name="roles.{{ $id }}.role" />
                            </form>
                            <form wire:submit="setModel('{{ $id }}')">
                                <div class="flex flex-wrap gap-2 [&>[data-flux-input]]:min-w-40 [&>[data-flux-input]]:flex-1">
                                    <flux:input wire:model="models.{{ $id }}" maxlength="100" :placeholder="__('States its model in each run')" :aria-label="__('Fixed model of :integration', ['integration' => $integration->name])" />
                                    <flux:button type="submit">{{ __('Set model') }}</flux:button>
                                </div>
                                <flux:error name="models.{{ $id }}.model" />
                            </form>
                        @endcan
                    </article>
                @empty
                    <flux:text>{{ __('None yet.') }}</flux:text>
                @endforelse

                @can('manage', $account)
                    <form wire:submit="create" class="space-y-3">
                        <flux:input wire:model="integrationForm.name" maxlength="50" :label="__('New integration')" :description="__('You can also name one when you connect.')" :placeholder="__('My Claude')" required />
                        <flux:radio.group wire:model="integrationForm.role" :label="__('Role')">
                            @foreach ($integrationRoles as $role)
                                <flux:radio :value="$role->value" :label="$role->label()" :description="$role->description()" />
                            @endforeach
                        </flux:radio.group>
                        <flux:input wire:model="integrationForm.model" maxlength="100" :label="__('Fixed model (optional)')" :description="__('Without one, it states its model when it starts a run.')" :placeholder="__('Fable 5.2')" />
                        <flux:button type="submit" size="sm">{{ __('Add integration') }}</flux:button>
                    </form>
                @endcan
            </section>

            <section class="space-y-4">
                <h3 class="font-bold">{{ __('How to connect') }}</h3>
                <flux:input :value="$address" :label="__('Address')" readonly copyable />
                <div class="space-y-1">
                    <h4 class="font-semibold">{{ __('Claude chat') }}</h4>
                    <flux:text>{{ __('In Claude’s settings, open Connectors, add a custom connector with the address above, then choose Connect.') }}</flux:text>
                </div>
                <div class="space-y-2">
                    <h4 class="font-semibold">{{ __('Claude Code') }}</h4>
                    <flux:text>{{ __('Run this in a terminal. Then open Claude Code, type /mcp, choose projectile and authenticate.') }}</flux:text>
                    <flux:input value="claude mcp add --transport http --scope user projectile {{ $address }}" :aria-label="__('Command for Claude Code')" readonly copyable class="font-mono" />
                </div>
                <flux:text>{{ __('Either way, Projectile opens and asks which integration the connection is.') }}</flux:text>
            </section>
        </div>
    </x-settings.layout>
</x-page>
