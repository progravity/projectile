<x-settings.layout route="statuses-and-labels.edit" :heading="__('Statuses')" :subheading="__('Labels and the names of the statuses are the same in every project in :account.', ['account' => $account->name])">
    @can('manage', $account)
        <form wire:submit="saveStatuses" class="space-y-5">
            @foreach ($statuses as $status)
                <flux:field wire:key="status-{{ $status->kind->value }}">
                    <flux:label>{{ $status->kind->defaultName() }}</flux:label>
                    <flux:input wire:model="statusNames.{{ $status->kind->value }}" />
                    <flux:error name="statusNames.{{ $status->kind->value }}.name" />
                </flux:field>
            @endforeach
            <flux:button type="submit" variant="primary">{{ __('Save statuses') }}</flux:button>
        </form>
    @else
        <p>{{ $statuses->pluck('name')->join(', ') }}</p>
    @endcan

    <section aria-labelledby="labels" class="mt-13">
        <h2 id="labels" class="text-section">{{ __('Labels') }}</h2>
        <dl class="mt-4">
            @foreach ($labelGroups as $group => $labels)
                <div wire:key="group-{{ $loop->index }}" class="flex gap-x-4 border-t border-line py-3.5 max-sm:flex-wrap">
                    <dt class="w-24 shrink-0 text-muted max-sm:w-full">{{ $group === '' ? __('No group') : $group }}</dt>
                    <dd class="min-w-0 flex-1 break-words">{{ $labels->pluck('name')->join(', ') }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    @can('manage', $account)
        <form wire:submit="createLabel" class="mt-13 space-y-5 border-t border-line pt-10">
            <h2 class="text-section">{{ __('Add a label') }}</h2>
            <flux:input wire:model="labelForm.name" :label="__('Name')" required />
            <flux:input wire:model="labelForm.group" :label="__('Group (optional)')" :description="__('An issue has at most one label from a group, such as Type.')" />
            <flux:button type="submit">{{ __('Add label') }}</flux:button>
        </form>
    @endcan
</x-settings.layout>
