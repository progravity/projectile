<div class="max-w-5xl space-y-10">
    <div class="flex flex-wrap items-center gap-3">
        <flux:heading size="xl" level="1">{{ $project->name }}</flux:heading>
        <flux:badge>{{ $project->prefix }}</flux:badge>
        <flux:spacer />
        <flux:button size="sm" :href="route('projects.issues', $project->prefix)" wire:navigate>{{ __('Issues') }}</flux:button>
        <flux:button size="sm" :href="route('projects.follow-ups', $project->prefix)" wire:navigate>{{ __('Follow-ups') }}</flux:button>
        @can('contribute', $account)
            <flux:button size="sm" :href="route('projects.edit', $project->prefix)" wire:navigate>{{ __('Edit project') }}</flux:button>
        @endcan
    </div>

    <section class="space-y-4">
        <div class="flex items-start gap-3">
            <div>
                <flux:heading size="lg" level="2">{{ __('Pick up here') }}</flux:heading>
                @if ($project->pickUpList)
                    <x-author :of="$project->pickUpList" :at="$project->pickUpList->written_at" />
                @endif
            </div>
            <flux:spacer />
            @if (! $editingPickUp)
                @can('contribute', $account)
                    <flux:button size="sm" wire:click="editPickUp">{{ __('Edit steps') }}</flux:button>
                @endcan
            @endif
        </div>

        @if ($editingPickUp)
            <form wire:submit="savePickUp" class="max-w-3xl space-y-6">
                @foreach ($steps as $place => $step)
                    <div wire:key="edit-step-{{ $place }}" class="space-y-3 border-s-2 border-zinc-200 ps-4 dark:border-zinc-700">
                        <flux:input wire:model="steps.{{ $place }}.text" :label="__('Step :number', ['number' => $place + 1])" maxlength="1000" />
                        <flux:textarea wire:model="steps.{{ $place }}.command" :label="__('Command or prompt to copy (optional)')" rows="2" />
                        <div class="flex gap-2">
                            @if ($place > 0)
                                <flux:button type="button" size="xs" wire:click="raiseStep({{ $place }})" :aria-label="__('Move step :number up', ['number' => $place + 1])">{{ __('Move up') }}</flux:button>
                            @endif
                            <flux:button type="button" size="xs" wire:click="removeStep({{ $place }})" :aria-label="__('Remove step :number', ['number' => $place + 1])">{{ __('Remove') }}</flux:button>
                        </div>
                    </div>
                @endforeach
                <flux:error name="steps" />
                <div class="flex gap-2">
                    <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
                    <flux:button type="button" wire:click="addStep">{{ __('Add a step') }}</flux:button>
                    <flux:button type="button" wire:click="cancelPickUp">{{ __('Cancel') }}</flux:button>
                </div>
            </form>
        @elseif ($project->pickUpSteps->isEmpty())
            <flux:text>{{ __('No steps yet.') }}</flux:text>
        @else
            <ol class="space-y-4">
                @foreach ($project->pickUpSteps as $step)
                    <li wire:key="step-{{ $step->public_id }}-{{ $step->is_done ? 'done' : 'open' }}" class="space-y-2">
                        <label class="flex items-start gap-3 text-sm">
                            <input type="checkbox" class="mt-0.5 size-4 shrink-0" wire:change="tickStep('{{ $step->public_id }}', {{ $step->is_done ? 'false' : 'true' }})" @checked($step->is_done) @cannot('contribute', $account) disabled @endcannot />
                            <span @class(['min-w-0 break-words', 'text-zinc-500 line-through dark:text-zinc-400' => $step->is_done])>{{ $step->text }}</span>
                        </label>
                        @if ($step->command && ! $step->is_done)
                            <x-copyable :text="$step->command" class="ms-7" />
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    <section class="space-y-3">
        <flux:heading size="lg" level="2">{{ __('Featured documents') }}</flux:heading>
        @if ($featured->isEmpty())
            <flux:text>{{ __('None. A document can be featured on its own page.') }}</flux:text>
        @else
            <ul class="flex flex-wrap gap-x-6 gap-y-2">
                @foreach ($featured as $document)
                    <li wire:key="featured-{{ $document->public_id }}">
                        <flux:link :href="route('documents.show', $document)" wire:navigate>{{ $document->title }}</flux:link>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="space-y-3">
        <flux:heading size="lg" level="2">{{ __('Next up') }}</flux:heading>
        @if ($nextUp->isEmpty())
            <flux:text>{{ __('Nothing left to start in the epics in progress.') }}</flux:text>
        @else
            <ol class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($nextUp as $row)
                    @php($obstacle = $row->obstacle())
                    <li wire:key="next-{{ $row->issue->identifier() }}" class="py-2">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <x-issue-link :issue="$row->issue" />
                            <flux:spacer />
                            <flux:text size="sm">{{ $row->epic->name }}</flux:text>
                        </div>
                        @if ($obstacle)
                            <flux:text size="sm" color="amber">{{ $obstacle }}</flux:text>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    <section class="space-y-5">
        <flux:heading size="lg" level="2">{{ __('Waiting on you') }}</flux:heading>
        <flux:error name="follow_up" />

        @if ($waiting->count() === 0)
            <flux:text>{{ __('Nothing is waiting.') }}</flux:text>
        @endif

        @if ($waiting->inReview->isNotEmpty())
            <div class="space-y-2">
                <flux:heading level="3">{{ __('To review') }}</flux:heading>
                <ul class="space-y-3">
                    @foreach ($waiting->inReview as $issue)
                        <li wire:key="review-{{ $issue->identifier() }}" class="space-y-1">
                            <x-issue-link :$issue />
                            @if ($issue->latestRunEntry?->question)
                                <p class="text-sm break-words whitespace-pre-line">{{ $issue->latestRunEntry->question }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($waiting->followUps->isNotEmpty())
            <div class="space-y-2">
                <flux:heading level="3">{{ __('Follow-ups') }}</flux:heading>
                <ul class="space-y-4">
                    @foreach ($waiting->followUps as $followUp)
                        <li wire:key="follow-up-{{ $followUp->public_id }}" class="space-y-2">
                            <p class="text-sm break-words whitespace-pre-line">{{ $followUp->text }}</p>
                            <x-follow-up-origin :$followUp />
                            @can('contribute', $account)
                                <div class="flex gap-2">
                                    <flux:button size="xs" wire:click="closeFollowUp('{{ $followUp->public_id }}')">{{ __('Handled') }}</flux:button>
                                    <flux:button size="xs" wire:click="turnIntoIssue('{{ $followUp->public_id }}')">{{ __('Turn into an issue') }}</flux:button>
                                </div>
                            @endcan
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @foreach ([__('Manual') => $waiting->manual, __('Found') => $waiting->found] as $heading => $issues)
            @if ($issues->isNotEmpty())
                <div wire:key="waiting-{{ $loop->index }}" class="space-y-2">
                    <flux:heading level="3">{{ $heading }}</flux:heading>
                    <ul class="space-y-1">
                        @foreach ($issues as $issue)
                            <li wire:key="waiting-{{ $issue->identifier() }}"><x-issue-link :$issue /></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach
    </section>

    <section class="space-y-4">
        <flux:heading size="lg" level="2">{{ __('Epics') }}</flux:heading>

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

    <section class="space-y-3">
        <flux:heading size="lg" level="2">{{ __('Latest run') }}</flux:heading>
        @if ($latestRun === null)
            <flux:text>{{ __('No runs yet.') }}</flux:text>
        @else
            <div class="flex flex-wrap items-center gap-3">
                <flux:link :href="route('runs.show', $latestRun)" wire:navigate>{{ __('Run on :subject', ['subject' => $latestRun->epic->name ?? $latestRun->issue?->identifier()]) }}</flux:link>
                <flux:badge size="sm">{{ $latestRun->result->label() }}</flux:badge>
                @foreach ($latestRun->entries->countBy(fn ($entry) => $entry->outcome?->label() ?? __('No outcome yet')) as $outcome => $count)
                    <flux:text wire:key="outcome-{{ $loop->index }}" size="sm">{{ $outcome }}: {{ $count }}</flux:text>
                @endforeach
            </div>
            <x-author :of="$latestRun" :at="$latestRun->started_at" />
        @endif
    </section>

    <section class="space-y-4">
        <flux:heading size="lg" level="2">{{ __('About') }}</flux:heading>
        @if ($project->description)
            <x-markdown :text="$project->description" />
        @endif
        @if ($project->domains->isNotEmpty())
            <div class="flex flex-wrap items-center gap-2">
                <flux:text size="sm">{{ __('Domains') }}</flux:text>
                @foreach ($project->domains as $item)
                    <flux:badge wire:key="domain-{{ $item->public_id }}" size="sm">{{ $item->name }}</flux:badge>
                @endforeach
            </div>
        @endif
        <flux:heading level="3">{{ __('Workflow facts') }}</flux:heading>
        <x-workflow-facts :facts="$project->workflowFacts()" :own="$project->workflow_facts ?? []" />
    </section>

    <x-document-list :$documents :$account :heading="__('All documents')" />
</div>
