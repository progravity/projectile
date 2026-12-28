<x-page>
    <x-list-header :title="__('Projects')" :add="Gate::allows('contribute', $account) ? __('New project') : null" to="new-project" />

    @if ($projects->isEmpty())
        <p class="mt-8 text-muted">{{ __('No projects yet.') }}</p>
    @else
        <ul class="mt-6">
            @foreach ($projects as $project)
                @php($step = $project->nextStep)
                <x-row wire:key="project-{{ $project->prefix }}">
                    <a href="{{ route('projects.show', $project->prefix) }}" wire:navigate class="link">{{ $project->name }}</a>
                    <span class="ms-1.5 text-sm font-normal text-muted tabular-nums">{{ $project->prefix }}</span>
                    <x-slot:supporting>
                        <div class="flex items-center gap-1">
                            <p class="min-w-0 break-words">{{ $step ? __('Next: :step', ['step' => $step->text]) : __('No next step.') }}</p>
                            @if ($step?->command)
                                <x-copy-button :text="$step->command" :label="__('Copy the command for: :step', ['step' => $step->text])" class="-my-2.5" />
                            @endif
                        </div>
                    </x-slot:supporting>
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

    <section id="account-documents" aria-labelledby="account-documents-heading" class="mt-13 scroll-mt-16">
        <h2 id="account-documents-heading" class="text-section">{{ __('Account documents') }}</h2>
        <x-document-list :$documents class="mt-4" />
    </section>

    @can('contribute', $account)
        <form wire:submit="createProject" id="new-project" class="mt-13 scroll-mt-16 space-y-5 border-t border-line pt-10">
            <h2 class="text-section">{{ __('Add a project') }}</h2>
            <flux:input wire:model="projectForm.name" :label="__('Name')" required />
            <flux:input wire:model="projectForm.prefix" :label="__('Prefix')" :description="__('2 to 5 capital letters, such as CB. Its issues are numbered CB-1, CB-2 and so on.')" maxlength="5" required />
            <flux:textarea wire:model="projectForm.description" :label="__('Description (optional)')" :description="__('In Markdown.')" rows="3" />
            <flux:button type="submit" variant="primary">{{ __('Add project') }}</flux:button>
        </form>

        <x-new-document-form :main="false" class="mt-13 border-t border-line pt-10" />
    @endcan
</x-page>
