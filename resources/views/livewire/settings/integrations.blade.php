<x-settings.layout route="integrations.edit" :heading="__('Integrations')" :subheading="__('The AI connections to :account.', ['account' => $account->name])">
    @if ($integrations->isEmpty())
        <p class="text-muted">{{ __('None yet.') }}</p>
    @else
        <ul>
            @foreach ($integrations as $integration)
                @php($id = $integration->public_id)
                <li wire:key="integration-{{ $id }}" class="border-t border-line py-3.5">
                    <div class="flex items-start gap-x-4 max-sm:flex-wrap">
                        <div class="min-w-0 flex-1 max-sm:basis-full">
                            <h3 class="font-medium break-words">{{ $integration->name }}</h3>
                            <p class="text-sm text-muted">
                                {{ collect([$integration->is_active ? __('On') : __('Off'), $integration->role->label(), $integration->model])->filter()->join(' · ') }} &middot;
                                @if ($integration->last_used_at)
                                    {{ __('Last used') }} <time datetime="{{ $integration->last_used_at->toIso8601String() }}" title="{{ $integration->last_used_at->toDayDateTimeString() }} UTC">{{ $integration->last_used_at->diffForHumans() }}</time>
                                @else
                                    {{ __('Not used yet') }}
                                @endif
                            </p>
                        </div>
                        @can('manage', $account)
                            <div class="flex shrink-0 gap-6 text-sm">
                                @if ($editing !== $id)
                                    <button type="button" wire:click="edit('{{ $id }}')" class="link min-h-11" aria-label="{{ __('Edit :integration', ['integration' => $integration->name]) }}">{{ __('Edit') }}</button>
                                @endif
                                <button type="button" wire:click="switch('{{ $id }}', {{ $integration->is_active ? 'false' : 'true' }})" class="link min-h-11" aria-label="{{ $integration->is_active ? __('Switch off :integration', ['integration' => $integration->name]) : __('Switch on :integration', ['integration' => $integration->name]) }}">{{ $integration->is_active ? __('Switch off') : __('Switch on') }}</button>
                            </div>
                        @endcan
                    </div>
                    @if ($editing === $id && Gate::allows('manage', $account))
                        <form wire:submit="save" class="mt-4 mb-3 space-y-5">
                            <x-integration-fields form="editForm" :roles="$integrationRoles" x-init="$el.querySelector('input').focus()" />
                            <div class="flex gap-2">
                                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
                                <flux:button type="button" wire:click="cancelEdit">{{ __('Cancel') }}</flux:button>
                            </div>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    <section aria-labelledby="connect" class="mt-13">
        <h2 id="connect" class="text-section">{{ __('How to connect') }}</h2>
        <h3 class="mt-5 font-bold">{{ __('Claude chat') }}</h3>
        <p class="mt-1 text-ink2">{{ __('In Claude’s settings, open Connectors, add a custom connector with this address, then choose Connect.') }}</p>
        <x-command-box :text="$address" :label="__('Address')" class="mt-3" />
        <h3 class="mt-7 font-bold">{{ __('Claude Code') }}</h3>
        <p class="mt-1 text-ink2">{{ __('Run this in a terminal. Then open Claude Code, type /mcp, choose projectile and authenticate.') }}</p>
        <x-command-box :text="'claude mcp add --transport http --scope user projectile '.$address" class="mt-3" />
        <p class="mt-5 text-muted">{{ __('Either way, Projectile opens and asks which integration the connection is.') }}</p>
    </section>

    @can('manage', $account)
        <form wire:submit="create" class="mt-13 space-y-5 border-t border-line pt-10">
            <div>
                <h2 class="text-section">{{ __('Add an integration') }}</h2>
                <p class="mt-1 text-muted">{{ __('You can also name one when you connect.') }}</p>
            </div>
            <x-integration-fields form="integrationForm" :roles="$integrationRoles" />
            <flux:button type="submit" :variant="$editing === '' ? 'primary' : 'outline'">{{ __('Add integration') }}</flux:button>
        </form>
    @endcan
</x-settings.layout>
