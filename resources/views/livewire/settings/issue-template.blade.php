<x-settings.layout route="issue-template.edit" :heading="__('Issue template')" :subheading="__('It is the same in every project in :account.', ['account' => $account->name])">
    @can('manage', $account)
        <form wire:submit="save" class="space-y-5">
            <flux:textarea wire:model="templateForm.template" :label="__('Starting text for a new issue')" :description="__('In Markdown.')" rows="14" />
            <flux:textarea wire:model="templateForm.headings" :label="__('Required headings')" :description="__('One to a line. An issue cannot be marked ready until its description has each of them.')" rows="7" />
            <flux:error name="templateForm.headings.*" />
            <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
        </form>
    @else
        <x-markdown :text="$account->issue_template" />
        <p class="mt-8 text-muted">{{ __('Required headings: :headings', ['headings' => implode(', ', $account->issue_headings ?? []) ?: __('None')]) }}</p>
    @endcan
</x-settings.layout>
