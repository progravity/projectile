<x-page>
    <x-trail :links="[$project->name => route('projects.show', $project->prefix)]" />

    <section class="space-y-6">
        <h1 class="text-title break-words">{{ __('Issues') }}</h1>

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
            <ul>
                @foreach ($issues as $issue)
                    <x-row wire:key="issue-{{ $issue->identifier() }}" :$issue>
                        <a href="{{ route('issues.show', $issue->identifier()) }}" wire:navigate class="text-ink hover:underline">{{ $issue->title }}</a>
                        <x-slot:supporting>
                            {{ collect([$issue->status->name, $issue->is_ready ? __('Ready') : null, $issue->domain?->name, ...$issue->labels->pluck('name')])->filter()->join(' · ') }}
                        </x-slot:supporting>
                    </x-row>
                @endforeach
            </ul>
            {{ $issues->links() }}
        @endif

        @can('contribute', $account)
            <form wire:submit="createIssue" id="new-issue" class="scroll-mt-16 space-y-4 pt-6">
                <h2 class="text-section">{{ __('Add an issue') }}</h2>
                <flux:input wire:model="issueForm.title" :label="__('Title')" required />
                <flux:textarea wire:model="issueForm.description" :label="__('Description (optional)')" rows="14" />
                <flux:button type="submit" variant="primary">{{ __('Add issue') }}</flux:button>
            </form>
        @endcan
    </section>
</x-page>
