@php
    $place = $issue->epicIssue;
    $project = $issue->project;
    $blocked = $issue->isToCome() || $issue->isInProgress() ? $issue->waitsOn() : null;
@endphp

<x-page>
    <x-trail :links="[
        $project->name => route('projects.show', $project->prefix),
        ...($place ? [$place->epic->name => route('epics.show', $place->epic)] : [__('Issues') => route('projects.issues', $project->prefix)]),
    ]" />

    @if ($editing && $mayChange)
        <h1 class="text-title break-words">{{ __('Edit :issue', ['issue' => $issue->identifier()]) }}</h1>
        <form wire:submit="save" class="mt-6 space-y-5">
            <flux:input wire:model="issueForm.title" :label="__('Title')" required />
            <flux:textarea wire:model="issueForm.description" :label="__('Description')" :description="$account->issue_headings ? __('In Markdown. It needs these headings before the issue can be marked ready: :headings.', ['headings' => implode(', ', $account->issue_headings)]) : __('In Markdown.')" rows="18" />
            <flux:textarea wire:model="issueForm.agent_notes" :label="__('Agent notes')" :description="__('What Claude Code should know when it works on this, in Markdown.')" rows="8" />
            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
                <flux:button type="button" wire:click="cancelEdit">{{ __('Cancel') }}</flux:button>
            </div>
        </form>
    @else
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0 max-sm:w-full sm:flex-1">
                <p class="font-semibold text-muted tabular-nums">{{ $issue->identifier() }}</p>
                <h1 class="text-title break-words">{{ $issue->title }}</h1>
                @if ($blocked)
                    <p @class(['mt-2 break-words whitespace-pre-line', 'text-warn' => $issue->isInProgress(), 'text-muted' => ! $issue->isInProgress()])>{{ $blocked }}</p>
                @endif
            </div>
            @if ($mayChange)
                <flux:button wire:click="edit">{{ __('Edit issue') }}</flux:button>
            @endif
        </header>

        @if ($issue->isInReview())
            <x-waiting-callout :$issue :answer="$mayChange ? '#new-comment' : null" class="mt-6" />
        @endif

        @if ($issue->canStart())
            <p class="mt-6 text-sm font-semibold text-muted">{{ __('To work on it') }}</p>
            <x-command-box :text="'/issue-run '.$issue->identifier()" class="mt-2" />
        @endif

        <section aria-label="{{ __('Description') }}" class="mt-8">
            @if ($issue->description)
                <x-markdown :text="$issue->description" />
            @else
                <p class="text-muted">{{ __('No description.') }}</p>
            @endif
        </section>

        @if ($issue->agent_notes)
            <section aria-labelledby="agent-notes" class="mt-12">
                <h2 id="agent-notes" class="text-section">{{ __('Agent notes') }}</h2>
                <x-markdown :text="$issue->agent_notes" class="mt-3" />
            </section>
        @endif
    @endif

    @if ($issue->runEntries->isNotEmpty())
        <section aria-labelledby="runs" class="mt-12">
            <h2 id="runs" class="text-section">{{ __('Runs') }}</h2>
            <ul class="mt-4">
                @foreach ($issue->runEntries as $entry)
                    <x-run-entry wire:key="entry-{{ $entry->run->public_id }}" :$entry>
                        <a href="{{ route('runs.show', $entry->run) }}" wire:navigate class="link">{{ __('Run of :date', ['date' => $entry->run->started_at->format('M j, Y')]) }}</a>
                        <x-slot:byline><x-byline :of="$entry->run" :at="$entry->run->started_at" :verb="__('Run by')" /></x-slot:byline>
                    </x-run-entry>
                @endforeach
            </ul>
        </section>
    @endif

    <section id="comments" aria-labelledby="comments-heading" class="mt-12 scroll-mt-16">
        <h2 id="comments-heading" class="text-section">{{ __('Comments') }}</h2>

        @if ($issue->comments->isEmpty())
            <p class="mt-4 text-muted">{{ __('No comments yet.') }}</p>
        @else
            <ul class="mt-4">
                @foreach ($issue->comments as $comment)
                    <li wire:key="comment-{{ $loop->index }}" class="border-t border-line pt-3.5 pb-5">
                        <x-byline :of="$comment" :at="$comment->created_at" />
                        <x-markdown :text="$comment->body" class="mt-1" />
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($mayChange)
            <form wire:submit="addComment" class="mt-6 space-y-4">
                <flux:textarea id="new-comment" wire:model="commentForm.body" :label="__('Add a comment')" rows="4" class="scroll-mt-24" required />
                <flux:button type="submit">{{ __('Add comment') }}</flux:button>
            </form>
        @endif
    </section>

    <x-history :of="$issue" class="mt-12" />

    <x-slot:details>
        <x-details.section :title="__('Facts')" icon="facts">
            @if ($editingFacts && $mayChange)
                <form wire:key="facts-form" wire:submit="saveFacts" class="space-y-4">
                    <flux:select wire:model="status" :label="__('Status')" x-init="$el.focus()">
                        @foreach ($statuses as $item)
                            <flux:select.option :value="$item->kind->value">{{ $item->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:checkbox wire:model="ready" :label="__('Ready for Claude Code')" />
                    <flux:fieldset>
                        <flux:legend>{{ __('Labels') }}</flux:legend>
                        <div class="space-y-2">
                            @foreach ($labelGroups as $group => $items)
                                @if ($group !== '')
                                    <p class="text-xs text-muted">{{ $group }} ({{ __('at most one') }})</p>
                                @endif
                                @foreach ($items as $item)
                                    <flux:checkbox wire:key="label-{{ $item->public_id }}" wire:model="labels" :value="$item->public_id" :label="$item->name" />
                                @endforeach
                            @endforeach
                        </div>
                        <flux:error name="labels" />
                    </flux:fieldset>
                    @if ($domains->isNotEmpty())
                        <flux:select wire:model="domain" :label="__('Domain')">
                            <flux:select.option value="">{{ __('None') }}</flux:select.option>
                            @foreach ($domains as $item)
                                <flux:select.option :value="$item->public_id">{{ $item->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    @endif
                    <div class="flex gap-2">
                        <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
                        <flux:button type="button" wire:click="cancelFacts">{{ __('Cancel') }}</flux:button>
                    </div>
                </form>
            @else
                <dl class="facts">
                    <dt>{{ __('Status') }}</dt>
                    <dd>{{ $issue->status->name }}</dd>
                    <dt>{{ __('Ready for Claude Code') }}</dt>
                    <dd>{{ $issue->is_ready ? __('Yes') : __('No') }}</dd>
                    <dt>{{ __('Labels') }}</dt>
                    <dd>{{ $issue->labels->pluck('name')->join(', ') ?: __('None') }}</dd>
                    <dt>{{ __('Domain') }}</dt>
                    <dd>{{ $issue->domain->name ?? __('None') }}</dd>
                </dl>
                @if ($mayChange)
                    <button wire:key="edit-facts" type="button" wire:click="editFacts" class="link min-h-11">{{ __('Edit facts') }}</button>
                @endif
            @endif
        </x-details.section>

        @if ($place)
            <x-details.section :title="$place->position === null ? __('Epic') : __('Run order')" icon="epics" class="space-y-1">
                <p>
                    @if ($place->position !== null){{ __(':position of :count in', ['position' => $place->position, 'count' => $runOrderCount]) }}@endif
                    <a href="{{ route('epics.show', $place->epic) }}#run-order" wire:navigate class="link">{{ $place->epic->name }}</a>
                </p>
                @if ($place->position === null)
                    <p class="text-muted">{{ __('Left out of the run: :reason', ['reason' => $place->left_out_reason]) }}</p>
                @endif
                @if ($place->delivers)
                    <p class="text-muted">{{ __('Delivers: :what', ['what' => $place->delivers]) }}</p>
                @endif
                @if ($place->milestone)
                    <p class="text-muted">{{ __('Milestone: :name', ['name' => $place->milestone->name]) }}</p>
                @endif
            </x-details.section>
        @endif

        <x-details.section :title="__('Needs')" icon="arrow-up" class="space-y-2">
            @forelse ($issue->needs as $needed)
                <div wire:key="need-{{ $needed->identifier() }}">
                    <x-needed-issue :issue="$needed" />
                    @if ($editingNeeds && $mayChange)
                        <button type="button" wire:click="removeNeed('{{ $needed->identifier() }}')" class="link min-h-11" aria-label="{{ __('Remove :issue', ['issue' => $needed->identifier()]) }}">{{ __('Remove') }}</button>
                    @endif
                </div>
            @empty
                <p class="text-muted">{{ __('Nothing.') }}</p>
            @endforelse

            @if ($mayChange && $editingNeeds)
                <form wire:key="needs-form" wire:submit="addNeed" class="space-y-3 pt-1">
                    <flux:input wire:model="needs" :label="__('Add an issue it needs')" :placeholder="$project->prefix.'-1'" x-init="$el.querySelector('input')?.focus()" />
                    <div class="flex gap-2">
                        <flux:button type="submit">{{ __('Add') }}</flux:button>
                        <flux:button type="button" wire:click="toggleNeedsEditing">{{ __('Done') }}</flux:button>
                    </div>
                </form>
            @elseif ($mayChange)
                <button wire:key="edit-needs" type="button" wire:click="toggleNeedsEditing" class="link min-h-11">{{ __('Edit needs') }}</button>
            @endif
        </x-details.section>

        @if ($issue->neededBy->isNotEmpty())
            <x-details.section :title="__('Needed by')" icon="arrow-down" class="space-y-2">
                @foreach ($issue->neededBy as $needing)
                    <x-needed-issue wire:key="needed-by-{{ $needing->identifier() }}" :issue="$needing" />
                @endforeach
            </x-details.section>
        @endif

        <x-details.section :title="__('About')" icon="about">
            <x-byline :of="$issue" :verb="__('Written by')" class="mb-3" />
            @if ($issue->madeFromFollowUp)
                <p class="mb-3 text-muted">{{ __('From the follow-up: :text', ['text' => $issue->madeFromFollowUp->text]) }}</p>
            @endif
            <dl class="facts">
                <dt>{{ __('Created') }}</dt>
                <dd><x-date :at="$issue->created_at" /></dd>
                <dt>{{ __('Last changed') }}</dt>
                <dd><x-date :at="$issue->updated_at" /></dd>
            </dl>
        </x-details.section>
    </x-slot:details>
</x-page>
