<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Statuses and labels') }}</flux:heading>

    <x-settings.layout :heading="__('Statuses and labels')" :subheading="__('These apply to every project in :account', ['account' => $account->name])">
        <div class="space-y-10">
            <section class="space-y-3">
                <flux:heading level="3">{{ __('Statuses') }}</flux:heading>

                @foreach ($statuses as $status)
                    @can('manage', $account)
                        <form wire:key="status-{{ $status->kind->value }}" wire:submit="renameStatus('{{ $status->kind->value }}')">
                            <div class="flex gap-2">
                                <flux:input wire:model="statusNames.{{ $status->kind->value }}" :aria-label="__('Name for :status', ['status' => $status->kind->defaultName()])" />
                                <flux:button type="submit">{{ __('Rename') }}</flux:button>
                            </div>
                            <flux:error name="statusNames.{{ $status->kind->value }}.name" />
                        </form>
                    @else
                        <flux:text wire:key="status-{{ $status->kind->value }}">{{ $status->name }}</flux:text>
                    @endcan
                @endforeach
            </section>

            <section class="space-y-3">
                <flux:heading level="3">{{ __('Labels') }}</flux:heading>

                @foreach ($labelGroups as $group => $labels)
                    <div wire:key="group-{{ $loop->index }}" class="flex flex-wrap items-center gap-2">
                        @if ($group !== '')
                            <flux:text size="sm">{{ $group }}</flux:text>
                        @endif
                        @foreach ($labels as $label)
                            <flux:badge wire:key="label-{{ $label->public_id }}" size="sm">{{ $label->name }}</flux:badge>
                        @endforeach
                    </div>
                @endforeach

                @can('manage', $account)
                    <form wire:submit="createLabel" class="space-y-3">
                        <flux:input wire:model="labelForm.name" :label="__('New label')" required />
                        <flux:input wire:model="labelForm.group" :label="__('Group (optional)')" :description="__('An issue has at most one label from a group, such as Type.')" />
                        <flux:button type="submit" size="sm">{{ __('Add label') }}</flux:button>
                    </form>
                @endcan
            </section>
        </div>
    </x-settings.layout>
</section>
