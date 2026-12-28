<x-page>
    <x-trail :links="[$issue->project->name => route('projects.show', $issue->project->prefix), __('Issues') => route('projects.issues', $issue->project->prefix)]" />
    <div class="space-y-10">
        @if ($editing)
            <form wire:submit="save" class="space-y-4">
                <flux:input wire:model="issueForm.title" :label="__('Title')" required />
                <flux:textarea wire:model="issueForm.description" :label="__('Description')" rows="14" />
                <flux:textarea wire:model="issueForm.agent_notes" :label="__('Agent notes')" rows="6" />
                <div class="flex gap-2">
                    <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
                    <flux:button type="button" wire:click="cancelEdit">{{ __('Close') }}</flux:button>
                </div>
            </form>
        @else
            <div class="flex flex-wrap items-start gap-3">
                <div class="min-w-0 sm:flex-1">
                    <h1 class="text-title break-words">{{ $issue->identifier() }} {{ $issue->title }}</h1>
                    <x-byline :of="$issue" :at="$issue->created_at" :verb="__('Written by')" class="mt-1.5" />
                </div>
                @can('contribute', $account)
                    <flux:button size="sm" wire:click="edit">{{ __('Edit issue') }}</flux:button>
                @endcan
            </div>

            @if ($issue->madeFromFollowUp)
                <flux:text size="sm">{{ __('From the follow-up: :text', ['text' => $issue->madeFromFollowUp->text]) }}</flux:text>
            @endif

            <section>
                @if ($issue->description)
                    <x-markdown :text="$issue->description" />
                @else
                    <flux:text>{{ __('No description.') }}</flux:text>
                @endif
            </section>

            <section class="space-y-2">
                <h2 class="text-section">{{ __('Agent notes') }}</h2>
                @if ($issue->agent_notes)
                    <x-markdown :text="$issue->agent_notes" />
                @else
                    <flux:text>{{ __('None.') }}</flux:text>
                @endif
            </section>
        @endif

        @if ($issue->runEntries->isNotEmpty())
            <section class="space-y-4">
                <h2 class="text-section">{{ __('Runs') }}</h2>
                @foreach ($issue->runEntries as $entry)
                    <article wire:key="entry-{{ $entry->run->public_id }}" class="space-y-3 border-s-2 border-field ps-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <flux:link :href="route('runs.show', $entry->run)" wire:navigate>{{ __('Run of :time', ['time' => $entry->run->started_at->toDayDateTimeString().' UTC']) }}</flux:link>
                            <x-run-outcome :$entry />
                        </div>
                        <x-byline :of="$entry->run" />
                        <x-run-entry :$entry />
                    </article>
                @endforeach
            </section>
        @endif

        <section id="comments" class="scroll-mt-16 space-y-4">
            <h2 class="text-section">{{ __('Comments') }}</h2>

            @forelse ($issue->comments as $comment)
                <article wire:key="comment-{{ $loop->index }}" class="space-y-1 border-s-2 border-field ps-4">
                    <x-byline :of="$comment" :at="$comment->created_at" />
                    <x-markdown :text="$comment->body" />
                </article>
            @empty
                <flux:text>{{ __('No comments yet.') }}</flux:text>
            @endforelse

            @can('contribute', $account)
                <form wire:submit="addComment" class="space-y-3">
                    <flux:textarea wire:model="commentForm.body" :label="__('Add a comment')" rows="4" required />
                    <flux:button type="submit" size="sm">{{ __('Add comment') }}</flux:button>
                </form>
            @endcan
        </section>

        <x-history :of="$issue" />
    </div>

    <x-slot:details>
        <x-details.section :title="__('Facts')" icon="facts">
            @can('contribute', $account)
                <form wire:submit="saveFacts" class="space-y-4">
                    <flux:select wire:model="status" :label="__('Status')">
                        @foreach ($statuses as $item)
                            <flux:select.option :value="$item->kind->value">{{ $item->name }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    @if ($domains->isNotEmpty())
                        <flux:select wire:model="domain" :label="__('Domain')">
                            <flux:select.option value="">{{ __('None') }}</flux:select.option>
                            @foreach ($domains as $item)
                                <flux:select.option :value="$item->public_id">{{ $item->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    @endif

                    <flux:checkbox wire:model="ready" :label="__('Ready for Claude Code')" />

                    <flux:fieldset>
                        <flux:legend>{{ __('Labels') }}</flux:legend>
                        <div class="space-y-2">
                            @foreach ($labelGroups as $group => $items)
                                @if ($group !== '')
                                    <flux:text size="sm">{{ $group }} ({{ __('at most one') }})</flux:text>
                                @endif
                                @foreach ($items as $item)
                                    <flux:checkbox wire:key="label-{{ $item->public_id }}" wire:model="labels" :value="$item->public_id" :label="$item->name" />
                                @endforeach
                            @endforeach
                        </div>
                        <flux:error name="labels" />
                    </flux:fieldset>

                    <div class="flex items-center gap-3">
                        <flux:button type="submit" size="sm">{{ __('Save details') }}</flux:button>
                        <span x-data="{ shown: false }" x-on:facts-saved.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak class="text-sm">{{ __('Saved.') }}</span>
                    </div>
                </form>
            @else
                <dl class="facts">
                    <dt class="font-medium">{{ __('Status') }}</dt>
                    <dd>{{ $issue->status->name }}</dd>
                    <dt class="font-medium">{{ __('Domain') }}</dt>
                    <dd>{{ $issue->domain->name ?? __('None') }}</dd>
                    <dt class="font-medium">{{ __('Ready for Claude Code') }}</dt>
                    <dd>{{ $issue->is_ready ? __('Yes') : __('No') }}</dd>
                    <dt class="font-medium">{{ __('Labels') }}</dt>
                    <dd>{{ $issue->labels->pluck('name')->join(', ') ?: __('None') }}</dd>
                </dl>
            @endcan
        </x-details.section>

        @if ($issue->epicIssue)
            <x-details.section :title="__('Epic')" icon="epics" class="space-y-1">
                <flux:link :href="route('epics.show', $issue->epicIssue->epic)" wire:navigate>{{ $issue->epicIssue->epic->name }}</flux:link>
                @if ($issue->epicIssue->position !== null)
                    <flux:text>{{ __(':position of :count in the run order', ['position' => $issue->epicIssue->position, 'count' => $runOrderCount]) }}</flux:text>
                    @if ($issue->epicIssue->delivers)
                        <flux:text>{{ __('Delivers: :what', ['what' => $issue->epicIssue->delivers]) }}</flux:text>
                    @endif
                @else
                    <flux:text>{{ __('Left out of the run: :reason', ['reason' => $issue->epicIssue->left_out_reason]) }}</flux:text>
                @endif
                @if ($issue->epicIssue->milestone)
                    <flux:text>{{ __('Milestone: :name', ['name' => $issue->epicIssue->milestone->name]) }}</flux:text>
                @endif
            </x-details.section>
        @endif

        <x-details.section :title="__('Needs')" icon="issues" class="space-y-3">
            @forelse ($issue->needs as $needed)
                <div wire:key="need-{{ $needed->identifier() }}" class="flex items-start gap-2 text-sm">
                    <div class="min-w-0 flex-1">
                        <flux:link :href="route('issues.show', $needed->identifier())" wire:navigate>{{ $needed->identifier() }}</flux:link>
                        {{ $needed->title }} ({{ $needed->status->name }})
                    </div>
                    @can('contribute', $account)
                        <flux:button size="sm" wire:click="removeNeed('{{ $needed->identifier() }}')" :aria-label="__('Remove :issue', ['issue' => $needed->identifier()])">{{ __('Remove') }}</flux:button>
                    @endcan
                </div>
            @empty
                <flux:text>{{ __('Nothing.') }}</flux:text>
            @endforelse

            @can('contribute', $account)
                <form wire:submit="addNeed" class="space-y-2">
                    <flux:input wire:model="needs" :label="__('Add an issue it needs')" :placeholder="$issue->project->prefix.'-1'" />
                    <flux:button type="submit" size="sm">{{ __('Add need') }}</flux:button>
                </form>
            @endcan
        </x-details.section>
    </x-slot:details>
</x-page>
