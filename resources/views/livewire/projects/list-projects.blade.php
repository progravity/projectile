<div class="max-w-4xl space-y-10">
    <section class="space-y-4">
        <flux:heading size="xl" level="1">{{ __('Projects') }}</flux:heading>

        @if ($projects->isEmpty())
            <flux:text>{{ __('No projects yet.') }}</flux:text>
        @else
            <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($projects as $project)
                    <li wire:key="project-{{ $project->prefix }}" class="flex items-start gap-3 py-3">
                        <flux:badge size="sm">{{ $project->prefix }}</flux:badge>
                        <div class="min-w-0 flex-1">
                            <flux:link :href="route('projects.show', $project->prefix)" wire:navigate>{{ $project->name }}</flux:link>
                            <flux:text size="sm" class="break-words">{{ $project->nextStep ? __('Next: :step', ['step' => $project->nextStep->text]) : __('No next step.') }}</flux:text>
                        </div>
                        @if ($waiting[$project->id] ?? 0)
                            <flux:badge size="sm" color="amber" class="shrink-0">{{ __(':count waiting on you', ['count' => $waiting[$project->id]]) }}</flux:badge>
                        @else
                            <flux:text size="sm" class="shrink-0">{{ __('Nothing waiting') }}</flux:text>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @can('contribute', $account)
        <form wire:submit="createProject" class="max-w-lg space-y-4">
            <flux:heading level="2">{{ __('Add a project') }}</flux:heading>
            <flux:input wire:model="projectForm.name" :label="__('Name')" required />
            <flux:input wire:model="projectForm.prefix" :label="__('Prefix')" :description="__('2 to 5 capital letters, such as CB. Its issues are numbered CB-1, CB-2 and so on.')" maxlength="5" required />
            <flux:textarea wire:model="projectForm.description" :label="__('Description (optional)')" rows="3" />
            <flux:button type="submit" variant="primary">{{ __('Add project') }}</flux:button>
        </form>
    @endcan

    <x-document-list :$documents :$account :heading="__('Account documents')" />
</div>
