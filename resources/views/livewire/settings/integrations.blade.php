<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Integrations') }}</flux:heading>

    <x-settings.layout :heading="__('Integrations')" :subheading="__('The AI connections to :account', ['account' => $account->name])">
        <div class="space-y-10">
            <section class="space-y-6">
                @forelse ($integrations as $integration)
                    @php($id = $integration->public_id)
                    <article wire:key="integration-{{ $id }}" class="space-y-2">
                        <div class="flex items-center gap-2">
                            <flux:heading level="3">{{ $integration->name }}</flux:heading>
                            <flux:badge size="sm" :color="$integration->is_active ? 'green' : 'zinc'">{{ $integration->is_active ? __('On') : __('Off') }}</flux:badge>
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
                                <div class="flex gap-2">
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
                        @endcan
                    </article>
                @empty
                    <flux:text>{{ __('None yet.') }}</flux:text>
                @endforelse

                @can('manage', $account)
                    <form wire:submit="create" class="space-y-3">
                        <flux:input wire:model="integrationForm.name" maxlength="50" :label="__('New integration')" :description="__('You can also name one when you connect.')" :placeholder="__('My Claude')" required />
                        <flux:button type="submit" size="sm">{{ __('Add integration') }}</flux:button>
                    </form>
                @endcan
            </section>

            <section class="space-y-4">
                <flux:heading level="3">{{ __('How to connect') }}</flux:heading>
                <flux:input :value="$address" :label="__('Address')" readonly copyable />
                <div class="space-y-1">
                    <flux:heading level="4">{{ __('Claude chat') }}</flux:heading>
                    <flux:text>{{ __('In Claude’s settings, open Connectors, add a custom connector with the address above, then choose Connect.') }}</flux:text>
                </div>
                <div class="space-y-2">
                    <flux:heading level="4">{{ __('Claude Code') }}</flux:heading>
                    <flux:text>{{ __('Run this in a terminal. Then open Claude Code, type /mcp, choose projectile and authenticate.') }}</flux:text>
                    <flux:input value="claude mcp add --transport http --scope user projectile {{ $address }}" :aria-label="__('Command for Claude Code')" readonly copyable class="font-mono" />
                </div>
                <flux:text>{{ __('Either way, Projectile opens and asks which integration the connection is.') }}</flux:text>
            </section>
        </div>
    </x-settings.layout>
</section>
