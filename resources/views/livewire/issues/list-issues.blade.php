<div class="max-w-5xl space-y-6">
    <flux:link :href="route('projects.show', $project->prefix)" wire:navigate>{{ $project->name }}</flux:link>

    <section class="space-y-4">
        <flux:heading size="xl" level="1">{{ __('Issues') }}</flux:heading>

        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
            <flux:select wire:model.live="status" :label="__('Status')">
                <flux:select.option value="">{{ __('Any') }}</flux:select.option>
                @foreach ($statuses as $item)
                    <flux:select.option :value="$item->kind->value">{{ $item->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="label" :label="__('Label')">
                <flux:select.option value="">{{ __('Any') }}</flux:select.option>
                @foreach ($labels as $item)
                    <flux:select.option :value="$item->public_id">{{ $item->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="domain" :label="__('Domain')">
                <flux:select.option value="">{{ __('Any') }}</flux:select.option>
                @foreach ($domains as $item)
                    <flux:select.option :value="$item->public_id">{{ $item->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="ready" :label="__('Ready for Claude Code')">
                <flux:select.option value="">{{ __('Any') }}</flux:select.option>
                <flux:select.option value="yes">{{ __('Ready') }}</flux:select.option>
                <flux:select.option value="no">{{ __('Not ready') }}</flux:select.option>
            </flux:select>
        </div>

        @if ($issues->isEmpty())
            <flux:text>{{ __('No issues to show.') }}</flux:text>
        @else
            <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($issues as $issue)
                    <li wire:key="issue-{{ $issue->identifier() }}" class="flex flex-wrap items-center gap-x-3 gap-y-1 py-2">
                        <flux:text class="w-16 shrink-0">{{ $issue->identifier() }}</flux:text>
                        <flux:link :href="route('issues.show', $issue->identifier())" wire:navigate>{{ $issue->title }}</flux:link>
                        <flux:spacer />
                        @if ($issue->is_ready)
                            <flux:badge size="sm" color="green">{{ __('Ready') }}</flux:badge>
                        @endif
                        @if ($issue->domain)
                            <flux:badge size="sm" color="sky">{{ $issue->domain->name }}</flux:badge>
                        @endif
                        @foreach ($issue->labels as $item)
                            <flux:badge size="sm">{{ $item->name }}</flux:badge>
                        @endforeach
                        <flux:text size="sm" class="w-24 text-end">{{ $issue->status->name }}</flux:text>
                    </li>
                @endforeach
            </ul>
            {{ $issues->links() }}
        @endif

        @can('contribute', $account)
            <form wire:submit="createIssue" class="max-w-2xl space-y-3">
                <flux:heading level="2">{{ __('Add an issue') }}</flux:heading>
                <flux:input wire:model="issueForm.title" :label="__('Title')" required />
                <flux:textarea wire:model="issueForm.description" :label="__('Description (optional)')" rows="14" />
                <flux:button type="submit" size="sm">{{ __('Add issue') }}</flux:button>
            </form>
        @endcan
    </section>
</div>
