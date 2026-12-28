<x-page>
    <x-trail :links="[$project->name => route('projects.show', $project->prefix)]" />
    <h1 class="text-title break-words">{{ __('Edit project') }}</h1>

    <form wire:submit="save" class="mt-6 space-y-5">
        <flux:input wire:model="projectForm.name" :label="__('Name')" required />
        <flux:input wire:model="projectForm.prefix" :label="__('Prefix')" :description="__('Fixed once the project has issues.')" maxlength="5" required />
        <flux:textarea wire:model="projectForm.description" :label="__('Description')" :description="__('In Markdown.')" rows="8" />
        <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
    </form>

    <section aria-labelledby="domains" class="mt-13">
        <h2 id="domains" class="text-section">{{ __('Domains') }}</h2>
        <p class="mt-1 text-muted">{{ __('The parts of the project. An issue can be in one.') }}</p>

        @if ($domains->isNotEmpty())
            <form wire:submit="saveDomains" class="mt-5 space-y-5">
                @foreach ($domains as $item)
                    <div wire:key="domain-{{ $item->public_id }}">
                        <div class="flex items-center gap-x-5">
                            <div class="min-w-0 flex-1"><flux:input wire:model="domainNames.{{ $item->public_id }}" :aria-label="__('Name of :domain', ['domain' => $item->name])" /></div>
                            <button type="button" wire:click="removeDomain('{{ $item->public_id }}')" wire:confirm="{{ __('Remove this domain? Its issues will have no domain.') }}" class="link min-h-11 text-sm" aria-label="{{ __('Remove :domain', ['domain' => $item->name]) }}">{{ __('Remove') }}</button>
                        </div>
                        <flux:error name="domainNames.{{ $item->public_id }}.name" />
                    </div>
                @endforeach
                <flux:button type="submit">{{ __('Save domains') }}</flux:button>
            </form>
        @endif

        <form wire:submit="addDomain" class="mt-8 space-y-5">
            <flux:input wire:model="domainForm.name" :label="__('New domain')" />
            <flux:button type="submit">{{ __('Add domain') }}</flux:button>
        </form>
    </section>

    <form wire:submit="saveFacts" class="mt-13 space-y-5">
        <div>
            <h2 class="text-section">{{ __('Workflow facts') }}</h2>
            <p class="mt-1 text-muted">{{ __('How work is done in this project’s repo. A blank one takes the account’s, shown in its field.') }}</p>
        </div>
        <x-workflow-facts-fields :$inherited />
        <flux:button type="submit">{{ __('Save workflow facts') }}</flux:button>
    </form>
</x-page>
