<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Issue template') }}</flux:heading>

    <x-settings.layout :heading="__('Issue template')" :subheading="__('This applies to every project in :account', ['account' => $account->name])">
        @can('manage', $account)
            <form wire:submit="save" class="space-y-6">
                <flux:textarea wire:model="templateForm.template" :label="__('Starting text for a new issue')" rows="14" />
                <flux:textarea wire:model="templateForm.headings" :label="__('Required headings')" :description="__('One to a line. An issue cannot be marked ready until its description has each of them.')" rows="7" />
                <flux:error name="templateForm.headings.*" />
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            </form>
        @else
            <div class="space-y-4">
                <x-markdown :text="$account->issue_template" />
                <flux:text>{{ __('Required headings: :headings', ['headings' => implode(', ', $account->issue_headings ?? []) ?: __('None')]) }}</flux:text>
            </div>
        @endcan
    </x-settings.layout>
</section>
