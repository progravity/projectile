<x-page>
    <x-trail :links="[$epic->project->name => route('projects.show', $epic->project->prefix), __('Epics') => route('projects.epics', $epic->project->prefix)]" />

    @if ($editing && $mayChange)
        <h1 class="text-title break-words">{{ __('Edit :epic', ['epic' => $epic->name]) }}</h1>
        <div class="mt-6 space-y-12">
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
        </div>
    @else
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0 max-sm:w-full sm:flex-1">
                <h1 class="text-title break-words">{{ $epic->name }}</h1>
                <p class="mt-2 break-words text-ink2">{{ $epic->summary }}</p>
            </div>
            @if ($mayChange)
                <flux:button wire:click="edit">{{ __('Edit epic') }}</flux:button>
            @endif
        </header>

        @if ($order->total > 0)
            <x-progress-bar :finished="$order->finished" :total="$order->total" :waiting="$order->waiting" large class="mt-6" />
        @endif

        @if ($order->hasMoreToRun())
            <p class="mt-5 text-sm font-semibold text-muted">{{ $epic->latestRun ? __('To continue the run') : __('To start the run') }}</p>
            <x-command-box :text="'/epic-run '.$epic->slug" class="mt-2" />
        @endif

        <nav aria-label="{{ __('Epic') }}" class="mt-8 flex gap-7 border-b border-line">
            @foreach (['' => __('Run order'), 'plan' => __('Plan')] as $name => $label)
                <a wire:key="tab-{{ $name }}" href="{{ route('epics.show', [$epic, ...($name === '' ? [] : ['tab' => $name])]) }}" wire:click.prevent="$set('tab', '{{ $name }}')" @if (($tab === 'plan') === ($name === 'plan')) aria-current="page" @endif class="-mb-px flex min-h-12 items-center border-b-3 border-transparent px-0.5 font-medium text-muted hover:text-ink aria-[current=page]:border-accent aria-[current=page]:font-bold aria-[current=page]:text-ink">{{ $label }}</a>
            @endforeach
        </nav>

        @if ($tab === 'plan')
            <div wire:key="plan" class="mt-7 space-y-10">
                @foreach ($parts as $part => [$heading, $add])
                    @php $isEditing = $mayChange && array_key_exists($part, $partForm); @endphp
                    @if ($isEditing || $epic->$part)
                        <section wire:key="part-{{ $part }}" aria-labelledby="part-{{ $part }}">
                            <div class="flex items-center justify-between gap-3">
                                <h2 id="part-{{ $part }}" class="text-section">{{ $heading }}</h2>
                                @if ($mayChange && ! $isEditing)
                                    <button type="button" wire:click="editPart('{{ $part }}')" class="link min-h-11 text-sm" aria-label="{{ __('Edit “:part”', ['part' => $heading]) }}">{{ __('Edit') }}</button>
                                @endif
                            </div>
                            @if ($isEditing)
                                <form wire:submit="savePart('{{ $part }}')" class="mt-3 space-y-3">
                                    <flux:textarea wire:model="partForm.{{ $part }}" :aria-label="$heading" rows="10" x-init="$el.focus()" />
                                    <flux:error name="partForm.{{ $part }}" />
                                    <div class="flex gap-2">
                                        <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
                                        <flux:button type="button" wire:click="cancelPart('{{ $part }}')">{{ __('Cancel') }}</flux:button>
                                    </div>
                                </form>
                            @else
                                <x-markdown :text="$epic->$part" class="mt-2" />
                            @endif
                        </section>
                    @elseif ($mayChange)
                        <button wire:key="add-{{ $part }}" type="button" wire:click="editPart('{{ $part }}')" class="link block min-h-11">{{ $add }}</button>
                    @endif
                @endforeach
                @if (! $mayChange && ! collect($parts)->keys()->contains(fn (string $part) => $epic->$part !== null))
                    <p class="text-muted">{{ __('Nothing is written yet.') }}</p>
                @endif
            </div>
        @else
            <section wire:key="order" id="run-order" aria-labelledby="to-go" class="mt-7 scroll-mt-16">
                <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-1">
                    <h2 id="to-go" class="text-section">
                        @if ($order->rows->isEmpty())
                            {{ __('Run order') }}
                        @elseif ($order->total > 0 && $order->left() === 0)
                            {{ trans_choice('The only issue is finished|All :count are finished', $order->total) }}
                        @else
                            {{ __(':count to go', ['count' => $order->left()]) }}
                        @endif
                    </h2>
                    <div class="flex gap-6 text-sm">
                        @if ($order->left() > 0 && ! $editingOrder)
                            <button wire:key="needs" type="button" wire:click="$toggle('showsNeeds')" class="link min-h-11">{{ $showsNeeds ? __('Hide needs') : __('Show needs') }}</button>
                        @endif
                        @if ($mayChange)
                            <button wire:key="edit-order" type="button" wire:click="toggleOrderEditing" class="link min-h-11">{{ $editingOrder ? __('Done editing') : __('Edit order') }}</button>
                        @endif
                    </div>
                </div>

                @if ($order->rows->isEmpty())
                    <p class="mt-3 text-muted">{{ __('No issues in the run order yet.') }}</p>
                @elseif ($editingOrder && $mayChange)
                    <p class="mt-2 text-sm text-muted">{{ __('Drag an issue, or use its arrows. An issue cannot go ahead of one it needs.') }}</p>
                    @php $moved = $order->rows->first(fn ($row) => $row->issue->identifier() === $movedIssue); @endphp
                    <p role="status" class="sr-only">@if ($moved && ! $errors->has('position')){{ __(':issue is now :place of :count', ['issue' => $movedIssue, 'place' => $moved->position, 'count' => $order->rows->count()]) }}@endif</p>
                    <ol class="mt-3 divide-y divide-line border-y border-line" wire:sort="move" x-data="{
                        async shift(issue, place, way) {
                            try {
                                await $wire.move(issue, place);
                            } finally {
                                {{-- The row went to its new place, and the focus did not go with it. --}}
                                await $nextTick();
                                const buttons = [...document.querySelectorAll(`[data-issue='${issue}'] [data-move]:not(:disabled)`)];
                                (buttons.find((button) => button.dataset.move === way) ?? buttons[0])?.focus();
                            }
                        },
                    }">
                        @foreach ($order->rows as $row)
                            @php $identifier = $row->issue->identifier(); @endphp
                            <li wire:key="row-{{ $identifier }}" wire:sort:item="{{ $identifier }}" data-issue="{{ $identifier }}" class="bg-card py-2">
                                <x-epic-row-edit :$row :milestones="$epic->milestones" :isEditing="$editingIssue === $identifier">
                                    @foreach (['up' => [$loop->first, -1, __('Move :issue up', ['issue' => $identifier])], 'down' => [$loop->last, 1, __('Move :issue down', ['issue' => $identifier])]] as $way => [$isEnd, $step, $label])
                                        <button type="button" data-move="{{ $way }}" aria-label="{{ $label }}" @disabled($isEnd) x-on:click="shift('{{ $identifier }}', {{ $row->position - 1 + $step }}, '{{ $way }}')" class="flex size-11 items-center justify-center rounded-lg text-ink2 hover:bg-track disabled:invisible"><x-icon :name="'arrow-'.$way" /></button>
                                    @endforeach
                                </x-epic-row-edit>
                                @if ($movedIssue === $identifier)
                                    @error('position') <p role="alert" class="mt-1 text-sm font-medium text-warn">{{ $message }}</p> @enderror
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @else
                    @if ($order->next === null && $order->hasMoreToRun())
                        <p class="mt-2 text-muted">{{ __('Nothing can start yet. Every issue still to come waits on another one or is not ready.') }}</p>
                    @endif
                    <x-path class="mt-3.5">
                        @foreach ($order->stretches() as $stretch)
                            @php
                                $row = $stretch->first();
                                $last = $stretch->last();
                                $solid = $last->position <= $order->lastFinishedPlace();
                            @endphp
                            @if ($row->issue->isDone())
                                <x-path.step wire:key="finished-{{ $row->issue->identifier() }}" state="finished" :number="$row->position" :last="$loop->last" :$solid dense>
                                    <x-slot:title>
                                        <x-fold class="-mt-0.5">
                                            <x-slot:summary>{{ match ($stretch->count()) {
                                                1 => __(':first is finished', ['first' => $row->position]),
                                                2 => __(':first and :last are finished', ['first' => $row->position, 'last' => $last->position]),
                                                default => __(':first to :last are finished', ['first' => $row->position, 'last' => $last->position]),
                                            } }}</x-slot:summary>
                                            <ol class="mt-2 mb-1">
                                                @foreach ($stretch as $finished)
                                                    <x-issue-line wire:key="line-{{ $finished->issue->identifier() }}" :row="$finished" numbered />
                                                @endforeach
                                            </ol>
                                        </x-fold>
                                    </x-slot:title>
                                </x-path.step>
                            @else
                                @php $state = $order->stateOf($row); @endphp
                                <x-path.step wire:key="step-{{ $row->issue->identifier() }}" :$state :number="$row->position" :label="match (true) { $order->isNext($row) => __('Next'), $row->issue->isInProgress() => __('Now'), default => null }" :issue="$row->issue" :last="$loop->last" :$solid dense>
                                    <x-slot:title>{{ $row->issue->title }}@if ($state === 'canceled')<x-over :issue="$row->issue" />@elseif ($row->isUnready()) <span class="text-sm font-normal text-muted">&middot; {{ __('Not ready yet') }}</span>@endif</x-slot:title>
                                    @if ($state === 'waiting')
                                        <div class="mt-2.5 rounded-lg border border-line bg-code px-[18px] py-3.5">
                                            @if ($row->issue->question())
                                                <p class="text-sm font-bold text-warn">{{ __('Waiting on your answer') }}</p>
                                                <p class="mt-0.5 break-words whitespace-pre-line">{{ $row->issue->question() }}</p>
                                                @if ($mayChange)
                                                    <a href="{{ route('issues.show', $row->issue->identifier()) }}#comments" wire:navigate class="link -mb-2 flex min-h-11 w-fit items-center" aria-label="{{ __('Answer :issue', ['issue' => $row->issue->identifier()]) }}">{{ __('Answer') }}</a>
                                                @endif
                                            @else
                                                <p class="text-sm font-bold text-warn">{{ __('Waiting on you') }}</p>
                                                <p class="mt-0.5">{{ __('Check the work') }}</p>
                                            @endif
                                        </div>
                                    @endif
                                    @if ($row->issue->setback())
                                        <p class="text-sm break-words whitespace-pre-line text-warn">{{ $row->issue->setback() }}</p>
                                    @endif
                                    @if ($showsNeeds && $state !== 'canceled')
                                        @if ($row->needsLine()) <p class="text-sm text-muted">{{ $row->needsLine() }}</p> @endif
                                        @if ($row->delivers) <p class="text-sm break-words text-muted">{{ __('Delivers: :what', ['what' => $row->delivers]) }}</p> @endif
                                    @endif
                                </x-path.step>
                            @endif
                        @endforeach
                    </x-path>
                @endif

                @if ($mayChange && ($editingOrder || $order->rows->isEmpty()))
                    <form wire:submit="addIssue" class="mt-8 space-y-3">
                        <h3 class="font-bold">{{ __('Add an issue to the epic') }}</h3>
                        <flux:input wire:model="issueForm.issue" :label="__('Issue')" :placeholder="$epic->project->prefix.'-1'" required />
                        <flux:input wire:model="issueForm.delivers" :label="__('What it delivers, in one line (optional)')" maxlength="255" />
                        <flux:button type="submit" size="sm">{{ __('Add to the run order') }}</flux:button>
                    </form>
                @endif
            </section>

            @if ($leftOut->isNotEmpty())
                <section wire:key="left-out" aria-labelledby="not-in-run" class="mt-12">
                    <h2 id="not-in-run" class="text-section">{{ __('Not in this run') }} <span class="font-medium text-muted tabular-nums">{{ $epic->leftOut->count() }}</span></h2>
                    <ul class="mt-4">
                        @foreach ($editingOrder && $mayChange ? [] : $leftOut as $rows)
                            @php $row = $rows->first(); @endphp
                            @if ($rows->count() === 1)
                                <x-row wire:key="left-out-{{ $row->issue->identifier() }}" :issue="$row->issue">
                                    {{ $row->issue->title }}<x-over :issue="$row->issue" />
                                    <x-slot:supporting>{{ $row->left_out_reason }}</x-slot:supporting>
                                </x-row>
                            @else
                                <x-row wire:key="left-out-{{ $row->issue->identifier() }}">
                                    <x-fold>
                                        <x-slot:summary>{{ __(':count issues', ['count' => $rows->count()]) }}</x-slot:summary>
                                        <x-slot:supporting>{{ $row->left_out_reason }}</x-slot:supporting>
                                        <ul class="mt-1">
                                            @foreach ($rows as $item)
                                                <x-issue-line wire:key="line-{{ $item->issue->identifier() }}" :row="$item" />
                                            @endforeach
                                        </ul>
                                    </x-fold>
                                </x-row>
                            @endif
                        @endforeach
                        @foreach ($editingOrder && $mayChange ? $epic->leftOut : [] as $row)
                            <li wire:key="edit-left-out-{{ $row->issue->identifier() }}" class="border-t border-line py-2">
                                <x-epic-row-edit :$row :milestones="$epic->milestones" :isEditing="$editingIssue === $row->issue->identifier()" />
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endif

        <x-history :of="$epic" class="mt-12" />
    @endif

    <x-slot:details>
        @if ($epic->milestones->isNotEmpty())
            <x-details.section :title="__('Milestones')" icon="milestones" class="space-y-4">
                @foreach ($epic->milestones as $item)
                    @php
                        $rows = $milestoneRows->get($item->id, collect())->reject(fn ($row) => $row->issue->isCanceled());
                        $finished = $rows->filter(fn ($row) => $row->issue->isDone())->count();
                        $isAfter = $rows->every(fn ($row) => $row->position === null);
                    @endphp
                    <div wire:key="milestone-{{ $item->public_id }}">
                        <h3 class="font-semibold">{{ $item->name }}</h3>
                        @if ($rows->isEmpty())
                            <p class="text-xs text-muted">{{ __('No issues yet') }}</p>
                        @else
                            <x-progress-bar :$finished :total="$rows->count()" :note="$isAfter ? __('not in this run') : null" class="mt-1.5" />
                        @endif
                        @if ($item->description)
                            <x-markdown :text="$item->description" class="mt-1" />
                        @endif
                    </div>
                @endforeach
            </x-details.section>
        @endif

        <x-details.section :title="__('Latest run')" icon="runs">
            @if ($epic->latestRun === null)
                <p class="text-muted">{{ __('No runs yet.') }}</p>
            @else
                <x-latest-run :run="$epic->latestRun" :named="false" />
                <p class="mt-0.5"><x-health :$epic /></p>
                <a href="{{ route('projects.runs', ['prefix' => $epic->project->prefix, 'epic' => $epic->public_id]) }}" wire:navigate class="link flex min-h-11 w-fit items-center">{{ __('All runs') }}</a>
            @endif
        </x-details.section>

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

        <x-details.section :title="__('About')" icon="about">
            <dl class="facts">
                <dt>{{ __('Status') }}</dt>
                <dd>{{ $epic->status->label() }}</dd>
            </dl>
            <x-byline :of="$epic" :at="$epic->created_at" :verb="__('Written by')" />
        </x-details.section>
    </x-slot:details>
</x-page>
