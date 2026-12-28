<x-page>
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0 max-sm:w-full sm:flex-1">
            <h1 class="text-title break-words">{{ $project->name }}</h1>
            @if ($inProgress->count() === 1)
                @php
                    $epic = $inProgress->first();
                    $progress = $epic->progress();
                @endphp
                <p class="mt-1.5 text-muted">{{ $progress->total === 0
                    ? __(':epic is in progress.', ['epic' => $epic->name])
                    : trans_choice(':epic is in progress, with :finished of :count issue finished.|:epic is in progress, with :finished of :count issues finished.', $progress->total, ['epic' => $epic->name, 'finished' => $progress->finished]) }}</p>
            @elseif ($inProgress->count() > 1)
                <p class="mt-1.5 text-muted">{{ __(':count epics are in progress.', ['count' => $inProgress->count()]) }}</p>
            @elseif ($project->description)
                <x-markdown :text="$project->description" class="mt-1.5 text-muted" />
            @endif
        </div>
        @can('contribute', $account)
            <flux:button variant="primary" :href="route('projects.issues', $project->prefix).'#new-issue'" wire:navigate>{{ __('New issue') }}</flux:button>
        @endcan
    </header>

    <section aria-labelledby="pick-up" class="mt-10">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 id="pick-up" class="text-section">{{ __('Pick up here') }}</h2>
                @if ($project->pickUpList)
                    <x-byline :of="$project->pickUpList" :at="$project->pickUpList->written_at" :verb="__('Written by')" class="mt-1" />
                @endif
            </div>
            @if (! $editingPickUp)
                @can('contribute', $account)
                    <flux:button variant="ghost" wire:click="editPickUp">{{ __('Edit steps') }}</flux:button>
                @endcan
            @endif
        </div>

        @if ($editingPickUp)
            <form wire:submit="savePickUp" class="mt-6 space-y-6">
                @foreach ($steps as $place => $step)
                    <div wire:key="edit-step-{{ $place }}" class="space-y-3 border-t border-line pt-5">
                        <flux:input wire:model="steps.{{ $place }}.text" :label="__('Step :number', ['number' => $place + 1])" maxlength="1000" />
                        <flux:textarea wire:model="steps.{{ $place }}.command" :label="__('Command or prompt to copy (optional)')" rows="2" class="font-mono" />
                        <div class="flex gap-2">
                            @if ($place > 0)
                                <flux:button type="button" size="sm" wire:click="raiseStep({{ $place }})" :aria-label="__('Move step :number up', ['number' => $place + 1])">{{ __('Move up') }}</flux:button>
                            @endif
                            <flux:button type="button" size="sm" wire:click="removeStep({{ $place }})" :aria-label="__('Remove step :number', ['number' => $place + 1])">{{ __('Remove') }}</flux:button>
                        </div>
                    </div>
                @endforeach
                <flux:error name="steps" />
                <div class="flex flex-wrap gap-2">
                    <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
                    <flux:button type="button" wire:click="addStep">{{ __('Add a step') }}</flux:button>
                    <flux:button type="button" wire:click="cancelPickUp">{{ __('Cancel') }}</flux:button>
                </div>
            </form>
        @elseif ($project->pickUpSteps->isEmpty())
            <p class="mt-4 text-muted">{{ __('No steps yet.') }}</p>
        @else
            <x-path class="mt-[22px]">
                @foreach ($project->pickUpSteps as $step)
                    <x-path.step
                        wire:key="step-{{ $step->public_id }}"
                        :state="match (true) { $step->is_done => 'finished', $step->is($currentStep) => 'current', default => 'upcoming' }"
                        :number="$loop->iteration"
                        :last="$loop->last"
                        :action="Gate::allows('contribute', $account) ? 'tickStep(\''.$step->public_id.'\', '.($step->is_done ? 'false' : 'true').')' : null"
                        :pressed="$step->is_done"
                        :name="__('Step :number is done: :step', ['number' => $loop->iteration, 'step' => $step->text])"
                    >
                        <x-slot:title>{{ $step->text }}</x-slot:title>
                        @if ($step->command && ! $step->is_done)
                            <x-command-box :text="$step->command" class="mt-3" />
                        @endif
                    </x-path.step>
                @endforeach
            </x-path>
        @endif
    </section>

    <section aria-labelledby="waiting" class="mt-13">
        <h2 id="waiting" class="text-section">
            {{ __('Waiting on you') }}
            @if ($waiting->count() > 0)
                <span class="font-medium text-muted tabular-nums">{{ $waiting->count() }}</span>
            @endif
        </h2>
        <flux:error name="follow_up" />

        @if ($waiting->count() === 0)
            <p class="mt-4 text-muted">{{ __('Nothing is waiting on you.') }}</p>
        @else
            <ul class="mt-4">
                @foreach ($waiting->groups() as $group => [$label, $items])
                    @foreach (in_array($group, $wholeGroups, true) ? $items : $items->take(5) as $item)
                        @if ($item instanceof App\Models\FollowUp)
                            <x-row wire:key="waiting-{{ $item->public_id }}" :label="$loop->first ? $label : ''" :ruled="$loop->first">
                                <span class="whitespace-pre-line">{{ $item->text }}</span>
                                <x-slot:supporting>
                                    <x-follow-up-origin :followUp="$item" />
                                    @can('contribute', $account)
                                        <div class="mt-1 -ms-3.5 flex flex-wrap">
                                            <flux:button variant="ghost" size="sm" wire:click="closeFollowUp('{{ $item->public_id }}')">{{ __('Handled') }}</flux:button>
                                            <flux:button variant="ghost" size="sm" wire:click="turnIntoIssue('{{ $item->public_id }}')">{{ __('Turn into an issue') }}</flux:button>
                                        </div>
                                    @endcan
                                </x-slot:supporting>
                            </x-row>
                        @else
                            <x-row wire:key="waiting-{{ $item->identifier() }}" :label="$loop->first ? $label : ''" :lead="$loop->first && $group === 'answer'" :ruled="$loop->first" :issue="$item">
                                <span class="font-medium whitespace-pre-line">{{ $item->question() ?? $item->title }}</span>
                                <x-slot:supporting>@if ($group === 'review' && $item->isInReview()){{ __('Check the work') }}@endif</x-slot:supporting>
                            </x-row>
                        @endif
                    @endforeach

                    @if ($items->count() > 5 && ! in_array($group, $wholeGroups, true))
                        <li data-joined wire:key="all-{{ $group }}" class="pb-2 sm:ps-28">
                            <button type="button" wire:click="showAll('{{ $group }}')" class="link min-h-11 text-sm" aria-label="{{ __('Show all :count in :group', ['count' => $items->count(), 'group' => $label]) }}">{{ __('Show all :count', ['count' => $items->count()]) }}</button>
                        </li>
                    @endif
                @endforeach
            </ul>
        @endif
    </section>

    <section aria-labelledby="next-up" class="mt-12">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 id="next-up" class="text-section">{{ __('Next up') }}</h2>
            @if ($inProgress->count() === 1)
                <a href="{{ route('epics.show', $inProgress->first()) }}#run-order" wire:navigate class="link text-sm">{{ __(':epic run order', ['epic' => $inProgress->first()->name]) }}</a>
            @endif
        </div>

        @forelse ($inProgress as $epic)
            <div wire:key="next-{{ $epic->public_id }}" @class(['mt-4' => $loop->first, 'mt-8' => ! $loop->first])>
                @if ($inProgress->count() > 1)
                    <h3 class="mb-3 font-bold"><a href="{{ route('epics.show', $epic) }}#run-order" wire:navigate class="link font-bold">{{ $epic->name }}</a></h3>
                @endif
                @php
                    $rows = $epic->upNext();
                    $next = $epic->nextIssue();
                    $inHand = $rows->filter(fn ($row) => $row->issue->isInProgress())->count();
                @endphp
                @if ($rows->isEmpty())
                    <p class="text-muted">{{ __('Nothing is left to start.') }}</p>
                @else
                    <ol>
                        @foreach ($rows as $row)
                            @php
                                $isNow = $row->issue->isInProgress();
                                $isNext = $next?->is($row->issue) === true;
                            @endphp
                            <x-row wire:key="next-{{ $row->issue->identifier() }}" :label="match (true) { $isNow => __('Now'), $isNext => __('Next'), default => Number::ordinal($loop->iteration - $inHand) }" :lead="$isNow || $isNext" :issue="$row->issue">
                                {{ $row->issue->title }}
                                <x-slot:supporting>@if ($row->waitsOn())<span @class(['text-warn' => $isNow, 'whitespace-pre-line'])>{{ $row->waitsOn() }}</span>@endif</x-slot:supporting>
                            </x-row>
                        @endforeach
                    </ol>
                @endif
            </div>
        @empty
            <p class="mt-4 text-muted">{{ __('No epic is in progress.') }}</p>
        @endforelse
    </section>

    <x-slot:details>
        <x-details.section :title="__('Epics')" icon="epics" class="mt-1.5!">
            @if ($epics->isEmpty())
                <p class="text-muted">{{ __('No epic is in progress or planned.') }}</p>
            @endif
            @foreach ($epics as $epic)
                <a wire:key="epic-{{ $epic->public_id }}" href="{{ route('epics.show', $epic) }}" wire:navigate class="group block rounded-lg py-2.5 text-ink">
                    <div class="flex justify-between gap-2">
                        <span class="min-w-0 font-semibold group-hover:underline">{{ $epic->name }}</span>
                        <x-health :$epic class="shrink-0" />
                    </div>
                    <x-progress-bar :progress="$epic->progress()" class="mt-2" />
                </a>
            @endforeach
            <a href="{{ route('projects.epics', $project->prefix) }}" wire:navigate class="link flex min-h-11 w-fit items-center">{{ $epicCount > 1 ? __('All :count epics', ['count' => $epicCount]) : __('All epics') }}</a>
        </x-details.section>

        <x-details.section :title="__('Latest run')" icon="runs">
            @if ($latestRun === null)
                <p class="text-muted">{{ __('No runs yet.') }}</p>
            @else
                <x-latest-run :run="$latestRun" />
            @endif
        </x-details.section>

        <x-details.section :title="__('Featured documents')" icon="documents">
            @forelse ($featured as $document)
                <a wire:key="featured-{{ $document->public_id }}" href="{{ route('documents.show', $document) }}" wire:navigate class="link flex min-h-11 w-fit items-center">{{ $document->title }}</a>
            @empty
                <p class="text-muted">{{ __('None. A document can be featured on its own page.') }}</p>
            @endforelse
        </x-details.section>

        <x-details.section :title="__('About')" icon="about" class="space-y-4">
            @if ($project->description && $inProgress->isNotEmpty())
                <x-markdown :text="$project->description" />
            @endif
            @if ($project->domains->isNotEmpty())
                <div>
                    <h3 class="font-semibold">{{ __('Domains') }}</h3>
                    <p class="text-muted">{{ $project->domains->pluck('name')->join(', ') }}</p>
                </div>
            @endif
            <div>
                <h3 class="mb-1 font-semibold">{{ __('Workflow facts') }}</h3>
                <x-workflow-facts :facts="$project->workflowFacts()" :own="$project->workflow_facts ?? []" stacked />
            </div>
            @can('contribute', $account)
                <a href="{{ route('projects.edit', $project->prefix) }}" wire:navigate class="link flex min-h-11 w-fit items-center">{{ __('Edit project') }}</a>
            @endcan
        </x-details.section>
    </x-slot:details>
</x-page>
