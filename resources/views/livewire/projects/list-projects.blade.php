<x-page>
    <section class="space-y-4">
        <h1 class="text-title break-words">{{ __('Projects') }}</h1>

        @if ($projects->isEmpty())
            <flux:text>{{ __('No projects yet.') }}</flux:text>
        @else
            <ul>
                @foreach ($projects as $project)
                    <x-row wire:key="project-{{ $project->prefix }}">
                        <a href="{{ route('projects.show', $project->prefix) }}" wire:navigate class="link">{{ $project->name }}</a>
                        <span class="ms-1.5 text-sm font-normal text-muted tabular-nums">{{ $project->prefix }}</span>
                        <x-slot:supporting>{{ $project->nextStep ? __('Next: :step', ['step' => $project->nextStep->text]) : __('No next step.') }}</x-slot:supporting>
                        <x-slot:end>
                            @if ($waiting[$project->id] ?? 0)
                                <span class="font-semibold text-warn">{{ __(':count waiting on you', ['count' => $waiting[$project->id]]) }}</span>
                            @else
                                <span class="text-muted">{{ __('Nothing waiting') }}</span>
                            @endif
                        </x-slot:end>
                    </x-row>
                @endforeach
            </ul>
        @endif
    </section>

    @can('contribute', $account)
        <form wire:submit="createProject" id="new-project" class="mt-12 scroll-mt-16 space-y-4">
            <h2 class="text-section">{{ __('Add a project') }}</h2>
            <flux:input wire:model="projectForm.name" :label="__('Name')" required />
            <flux:input wire:model="projectForm.prefix" :label="__('Prefix')" :description="__('2 to 5 capital letters, such as CB. Its issues are numbered CB-1, CB-2 and so on.')" maxlength="5" required />
            <flux:textarea wire:model="projectForm.description" :label="__('Description (optional)')" rows="3" />
            <flux:button type="submit" variant="primary">{{ __('Add project') }}</flux:button>
        </form>
    @endcan

    <section class="mt-12">
        <h2 class="text-section">{{ __('Account documents') }}</h2>
        <x-document-list :$documents :$account class="mt-4" />
    </section>
</x-page>
