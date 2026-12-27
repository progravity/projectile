<div class="max-w-4xl space-y-10">
    <section class="space-y-4">
        <flux:heading size="xl" level="1">{{ __('Projects') }}</flux:heading>

        @if ($projects->isEmpty())
            <flux:text>{{ __('No projects yet.') }}</flux:text>
        @else
            <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($projects as $project)
                    <li wire:key="project-{{ $project->prefix }}" class="flex items-center gap-3 py-2">
                        <flux:badge size="sm">{{ $project->prefix }}</flux:badge>
                        <flux:link :href="route('projects.show', $project->prefix)" wire:navigate>{{ $project->name }}</flux:link>
                        <flux:spacer />
                        <flux:text size="sm">{{ trans_choice(':count issue|:count issues', $project->issues_count) }}</flux:text>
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
