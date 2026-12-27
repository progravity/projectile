<div class="max-w-5xl space-y-10">
    <section class="space-y-4">
        @if ($editing)
            <form wire:submit="save" class="max-w-2xl space-y-4">
                <flux:input wire:model="projectForm.name" :label="__('Name')" required />
                <flux:input wire:model="projectForm.prefix" :label="__('Prefix')" :description="__('Fixed once the project has issues.')" maxlength="5" required />
                <flux:textarea wire:model="projectForm.description" :label="__('Description')" rows="8" />
                <div class="flex gap-2">
                    <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
                    <flux:button type="button" wire:click="cancelEdit">{{ __('Close') }}</flux:button>
                </div>
            </form>
        @else
            <div class="flex items-center gap-3">
                <flux:heading size="xl" level="1">{{ $project->name }}</flux:heading>
                <flux:badge>{{ $project->prefix }}</flux:badge>
                <flux:spacer />
                @can('contribute', $account)
                    <flux:button size="sm" wire:click="edit">{{ __('Edit project') }}</flux:button>
                @endcan
            </div>

            @if ($project->description)
                <x-markdown :text="$project->description" />
            @endif
        @endif
    </section>

    @if ($editing)
        <section class="max-w-2xl space-y-3">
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
    @elseif ($domains->isNotEmpty())
        <section class="space-y-2">
            <flux:heading level="2">{{ __('Domains') }}</flux:heading>
            <div class="flex flex-wrap gap-2">
                @foreach ($domains as $item)
                    <flux:badge wire:key="domain-{{ $item->public_id }}" size="sm">{{ $item->name }}</flux:badge>
                @endforeach
            </div>
        </section>
    @endif

    <section class="space-y-4">
        <flux:heading level="2">{{ __('Epics') }}</flux:heading>

        @if ($epics->isEmpty())
            <flux:text>{{ __('No epics yet.') }}</flux:text>
        @else
            <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($epics as $epic)
                    <li wire:key="epic-{{ $epic->public_id }}" class="flex flex-wrap items-center gap-x-3 gap-y-1 py-2">
                        <div class="min-w-0 flex-1">
                            <flux:link :href="route('epics.show', $epic)" wire:navigate>{{ $epic->name }}</flux:link>
                            <flux:text size="sm">{{ $epic->summary }}</flux:text>
                        </div>
                        <x-epic-facts :$epic />
                    </li>
                @endforeach
            </ul>
        @endif

        @can('contribute', $account)
            <form wire:submit="createEpic" class="max-w-2xl space-y-3">
                <flux:heading level="3">{{ __('Add an epic') }}</flux:heading>
                <flux:input wire:model="epicForm.name" :label="__('Name')" maxlength="100" required />
                <flux:input wire:model="epicForm.summary" :label="__('Summary, in one line')" maxlength="255" required />
                <flux:button type="submit" size="sm">{{ __('Add epic') }}</flux:button>
            </form>
        @endcan
    </section>

    <section class="space-y-4">
        <flux:heading level="2">{{ __('Issues') }}</flux:heading>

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
                <flux:heading level="3">{{ __('Add an issue') }}</flux:heading>
                <flux:input wire:model="issueForm.title" :label="__('Title')" required />
                <flux:textarea wire:model="issueForm.description" :label="__('Description (optional)')" rows="4" />
                <flux:button type="submit" size="sm">{{ __('Add issue') }}</flux:button>
            </form>
        @endcan
    </section>

    <x-document-list :$documents :$account :heading="__('Documents')" />
</div>
