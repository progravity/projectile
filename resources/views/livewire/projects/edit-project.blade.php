<div class="max-w-2xl space-y-10">
    <flux:link :href="route('projects.show', $project->prefix)" wire:navigate>{{ $project->name }}</flux:link>

    <form wire:submit="save" class="space-y-4">
        <flux:heading size="xl" level="1">{{ __('Edit project') }}</flux:heading>
        <flux:input wire:model="projectForm.name" :label="__('Name')" required />
        <flux:input wire:model="projectForm.prefix" :label="__('Prefix')" :description="__('Fixed once the project has issues.')" maxlength="5" required />
        <flux:textarea wire:model="projectForm.description" :label="__('Description')" rows="8" />
        <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
    </form>

    <section class="space-y-3">
        <flux:heading level="2">{{ __('Domains') }}</flux:heading>

        @foreach ($domains as $item)
            <form wire:key="domain-{{ $item->public_id }}" wire:submit="renameDomain('{{ $item->public_id }}')">
                <div class="flex gap-2">
                    <flux:input wire:model="domainNames.{{ $item->public_id }}" :aria-label="__('Domain name')" />
                    <flux:button type="submit">{{ __('Rename') }}</flux:button>
                    <flux:button type="button" variant="danger" wire:click="removeDomain('{{ $item->public_id }}')" wire:confirm="{{ __('Remove this domain? Its issues will have no domain.') }}">{{ __('Remove') }}</flux:button>
                </div>
                <flux:error name="domainNames.{{ $item->public_id }}.name" />
            </form>
        @endforeach

        <form wire:submit="addDomain" class="space-y-2">
            <flux:input wire:model="domainForm.name" :label="__('New domain')" />
            <flux:button type="submit" size="sm">{{ __('Add domain') }}</flux:button>
        </form>
    </section>

    <form wire:submit="saveFacts" class="space-y-4">
        <flux:heading level="2">{{ __('Workflow facts') }}</flux:heading>
        <flux:text>{{ __('How work is done in this project’s repo. A blank one takes the account’s, shown in gray.') }}</flux:text>
        <x-workflow-facts-fields :$inherited />
        <flux:button type="submit">{{ __('Save workflow facts') }}</flux:button>
    </form>
</div>
