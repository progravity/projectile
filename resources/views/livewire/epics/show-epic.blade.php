<x-page>
    <x-trail :links="[$epic->project->name => route('projects.show', $epic->project->prefix), __('Epics') => route('projects.epics', $epic->project->prefix)]" />
    <div class="space-y-12">
    @if ($editing)
        <form wire:submit="save" class="space-y-4">
            <flux:input wire:model="epicForm.name" :label="__('Name')" maxlength="100" required />
            <flux:input wire:model="epicForm.summary" :label="__('Summary, in one line')" maxlength="255" required />
            <flux:field>
                <flux:label>{{ __('Status') }}</flux:label>
                <flux:select wire:model="status">
                    @foreach ($statuses as $item)
                        <flux:select.option :value="$item->value">{{ $item->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="epicForm.status" />
            </flux:field>
            <flux:textarea wire:model="epicForm.outcome" :label="__('Outcome')" rows="6" />
            <flux:textarea wire:model="epicForm.done_means" :label="__('What done means')" rows="6" />
            <flux:textarea wire:model="epicForm.not_included" :label="__('What is not part of it')" rows="4" />
            <flux:textarea wire:model="epicForm.after_run" :label="__('What comes after the run')" rows="4" />
            <flux:input wire:model="epicForm.repository" :label="__('Repository')" maxlength="255" />
            <flux:input wire:model="epicForm.branch" :label="__('Branch')" maxlength="255" />
            <flux:input wire:model="epicForm.commit_message_form" :label="__('Commit message form')" maxlength="255" />
            <flux:input wire:model="epicForm.time_cap_hours" type="number" min="1" max="168" :label="__('Time cap in hours')" />
            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
                <flux:button type="button" wire:click="cancelEdit">{{ __('Close') }}</flux:button>
            </div>
        </form>

        <section class="space-y-3">
            <h2 class="text-section">{{ __('Milestones') }}</h2>

            @foreach ($epic->milestones as $item)
                <form wire:key="milestone-{{ $item->public_id }}" wire:submit="saveMilestone('{{ $item->public_id }}')" class="space-y-2">
                    <flux:input wire:model="milestoneForms.{{ $item->public_id }}.name" :label="__('Name')" />
                    <flux:textarea wire:model="milestoneForms.{{ $item->public_id }}.description" :label="__('Description (optional)')" rows="3" />
                    <div class="flex gap-2">
                        <flux:button type="submit" size="sm">{{ __('Save milestone') }}</flux:button>
                        <flux:button type="button" size="sm" variant="danger" wire:click="removeMilestone('{{ $item->public_id }}')" wire:confirm="{{ __('Remove this milestone? Its issues will have no milestone.') }}">{{ __('Remove') }}</flux:button>
                    </div>
                </form>
            @endforeach

            <form wire:submit="addMilestone" class="space-y-2">
                <flux:input wire:model="milestoneForm.name" :label="__('New milestone')" />
                <flux:textarea wire:model="milestoneForm.description" :label="__('Description (optional)')" rows="3" />
                <flux:button type="submit" size="sm">{{ __('Add milestone') }}</flux:button>
            </form>
        </section>
    @else
        <section class="space-y-3">
            <div class="flex flex-wrap items-start gap-3">
                <div class="min-w-0 space-y-1.5 sm:flex-1">
                    <h1 class="text-title break-words">{{ $epic->name }}</h1>
                    <flux:text>{{ $epic->summary }}</flux:text>
                    <x-byline :of="$epic" :at="$epic->created_at" :verb="__('Written by')" />
                </div>
                <flux:spacer />
                @can('contribute', $account)
                    <flux:button size="sm" wire:click="edit">{{ __('Edit epic') }}</flux:button>
                @endcan
            </div>
            <div class="flex flex-wrap gap-x-2 text-sm">
                <span>{{ $epic->status->label() }}</span>
                <span aria-hidden="true" class="text-muted">&middot;</span>
                @if ($epic->health())
                    <x-health :$epic />
                @else
                    <span class="text-muted">{{ __('No runs yet') }}</span>
                @endif
            </div>
            <x-progress-bar :finished="$epic->finishedCount()" :total="$epic->runOrder->count()" />
        </section>

        <div class="space-y-10">
            @foreach ([
                __('Outcome') => $epic->outcome,
                __('What done means') => $epic->done_means,
                __('What is not part of it') => $epic->not_included,
                __('What comes after the run') => $epic->after_run,
            ] as $heading => $text)
                <section class="space-y-2">
                    <h2 class="text-section">{{ $heading }}</h2>
                    @if ($text)
                        <x-markdown :$text />
                    @else
                        <flux:text>{{ __('Not written yet.') }}</flux:text>
                    @endif
                </section>
            @endforeach
        </div>
    @endif

    <section id="run-order" class="scroll-mt-16 space-y-3">
        <h2 class="text-section">{{ __('Run order') }}</h2>
        <flux:error name="position" />

        @if ($rows->isEmpty())
            <flux:text>{{ __('No issues in the run order yet.') }}</flux:text>
        @else
            <ol class="divide-y divide-line border-t border-line" @can('contribute', $account) wire:sort="move" @endcan>
                @foreach ($rows as $row)
                    @php($identifier = $row->issue->identifier())
                    <li wire:key="row-{{ $identifier }}" wire:sort:item="{{ $identifier }}" class="space-y-2 py-3">
                        <div class="flex items-start gap-3">
                            @can('contribute', $account)
                                <span wire:sort:handle class="cursor-grab text-muted" title="{{ __('Drag to reorder') }}">
                                    <flux:icon.bars-3 class="size-5" />
                                </span>
                            @endcan
                            <span class="w-6 shrink-0 text-end text-sm">{{ $row->position }}</span>
                            <div class="min-w-0 flex-1 space-y-1 text-sm">
                                <div class="flex flex-wrap items-center gap-2">
                                    <flux:link :href="route('issues.show', $identifier)" wire:navigate>{{ $identifier }} {{ $row->issue->title }}</flux:link>
                                    @if ($nextIssue?->is($row->issue))
                                        <flux:badge size="sm">{{ __('Next') }}</flux:badge>
                                    @endif
                                    @if ($row->milestone)
                                        <flux:badge size="sm">{{ $row->milestone->name }}</flux:badge>
                                    @endif
                                </div>
                                @if ($row->delivers)
                                    <flux:text size="sm">{{ __('Delivers: :what', ['what' => $row->delivers]) }}</flux:text>
                                @endif
                                @if ($row->issue->needs->isNotEmpty())
                                    <flux:text size="sm">{{ __('Needs: :issues', ['issues' => $row->issue->needs->map->identifier()->join(', ')]) }}</flux:text>
                                @endif
                                @if ($row->isWaiting())
                                    <flux:text size="sm" class="text-warn!">{{ __('Waiting on :issues', ['issues' => $row->unfinishedNeeds()->map->identifier()->join(', ')]) }}</flux:text>
                                @endif
                            </div>
                            <flux:text size="sm" class="shrink-0">{{ $row->issue->status->name }}</flux:text>
                            @can('contribute', $account)
                                <flux:button size="sm" wire:click="editRow('{{ $identifier }}')" :aria-label="__('Edit :issue in this epic', ['issue' => $identifier])">{{ __('Edit') }}</flux:button>
                            @endcan
                        </div>
                        @if ($editingIssue === $identifier)
                            <x-epic-row-form :$row :milestones="$epic->milestones" wire:sort:ignore />
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif

        @can('contribute', $account)
            <form wire:submit="addIssue" class="space-y-3">
                <h3 class="font-bold">{{ __('Add an issue to the epic') }}</h3>
                <flux:input wire:model="issueForm.issue" :label="__('Issue')" :placeholder="$epic->project->prefix.'-1'" required />
                <flux:input wire:model="issueForm.delivers" :label="__('What it delivers, in one line (optional)')" maxlength="255" />
                <flux:button type="submit" size="sm">{{ __('Add to the run order') }}</flux:button>
            </form>
        @endcan
    </section>

    @if ($epic->leftOut->isNotEmpty())
        <section class="space-y-3">
            <h2 class="text-section">{{ __('Left out of the run') }}</h2>
            <ul class="divide-y divide-line border-t border-line">
                @foreach ($epic->leftOut as $row)
                    @php($identifier = $row->issue->identifier())
                    <li wire:key="left-out-{{ $identifier }}" class="space-y-2 py-3">
                        <div class="flex items-start gap-3">
                            <div class="min-w-0 flex-1 space-y-1 text-sm">
                                <div class="flex flex-wrap items-center gap-2">
                                    <flux:link :href="route('issues.show', $identifier)" wire:navigate>{{ $identifier }} {{ $row->issue->title }}</flux:link>
                                    @if ($row->milestone)
                                        <flux:badge size="sm">{{ $row->milestone->name }}</flux:badge>
                                    @endif
                                </div>
                                <flux:text size="sm">{{ $row->left_out_reason }}</flux:text>
                            </div>
                            <flux:text size="sm" class="shrink-0">{{ $row->issue->status->name }}</flux:text>
                            @can('contribute', $account)
                                <flux:button size="sm" wire:click="editRow('{{ $identifier }}')" :aria-label="__('Edit :issue in this epic', ['issue' => $identifier])">{{ __('Edit') }}</flux:button>
                            @endcan
                        </div>
                        @if ($editingIssue === $identifier)
                            <x-epic-row-form :$row :milestones="$epic->milestones" />
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="space-y-3">
        <h2 class="text-section">{{ __('Runs') }}</h2>
        @if ($runs->isEmpty())
            <flux:text>{{ __('No runs yet.') }}</flux:text>
        @else
            <ul class="divide-y divide-line border-t border-line">
                @foreach ($runs as $run)
                    <li wire:key="run-{{ $run->public_id }}" class="flex flex-wrap items-center gap-3 py-2 text-sm">
                        <flux:link :href="route('runs.show', $run)" wire:navigate>{{ $run->started_at->toDayDateTimeString() }} UTC</flux:link>
                        <flux:text size="sm">{{ $run->model }}</flux:text>
                        <flux:spacer />
                        <flux:text size="sm">{{ trans_choice(':count issue worked|:count issues worked', $run->entries_count) }}</flux:text>
                        <flux:badge size="sm">{{ $run->result->label() }}</flux:badge>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <x-history :of="$epic" />
    </div>

    <x-slot:details>
        <x-details.section :title="__('Run settings')" icon="settings">
            <dl class="facts">
                <dt class="font-medium">{{ __('Slug') }}</dt>
                <dd>{{ $epic->slug }}</dd>
                <dt class="font-medium">{{ __('Repository') }}</dt>
                <dd>{{ $epic->repository ?? __('Not set') }}</dd>
                <dt class="font-medium">{{ __('Branch') }}</dt>
                <dd>{{ $epic->branch ?? __('Not set') }}</dd>
                <dt class="font-medium">{{ __('Commit message form') }}</dt>
                <dd>{{ $epic->commit_message_form ?? __('Not set') }}</dd>
                <dt class="font-medium">{{ __('Time cap') }}</dt>
                <dd>{{ $epic->time_cap_hours ? trans_choice(':count hour|:count hours', $epic->time_cap_hours) : __('Not set') }}</dd>
            </dl>
        </x-details.section>

        @if ($epic->milestones->isNotEmpty())
            <x-details.section :title="__('Milestones')" icon="milestones">
                <ul class="space-y-1">
                    @foreach ($epic->milestones as $item)
                        <li wire:key="milestone-{{ $item->public_id }}">
                            {{ $item->name }}
                            @if ($item->description)
                                <x-markdown :text="$item->description" />
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-details.section>
        @endif
    </x-slot:details>
</x-page>
