<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Workflow facts') }}</flux:heading>

    <x-settings.layout :heading="__('Workflow facts')" :subheading="__('How work is done in a repo. A project can override any of them.')">
        @can('manage', $account)
            <form wire:submit="save" class="space-y-6">
                <x-workflow-facts-fields />
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            </form>
        @else
            <x-workflow-facts :facts="$account->workflow_facts ?? []" />
        @endcan
    </x-settings.layout>
</section>
