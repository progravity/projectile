<x-settings.layout route="workflow-facts.edit" :heading="__('Workflow facts')" :subheading="__('How work is done in a repo. A project can override any of them.')">
    @can('manage', $account)
        <form wire:submit="save" class="space-y-5">
            <x-workflow-facts-fields />
            <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
        </form>
    @else
        <x-workflow-facts :facts="$account->workflow_facts ?? []" />
    @endcan
</x-settings.layout>
