<div class="max-w-3xl space-y-8">
    <flux:link :href="route('projects.show', $run->project->prefix)" wire:navigate>{{ $run->project->name }}</flux:link>

    <section class="space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <flux:heading size="xl" level="1">
                {{ __('Run on') }}
                @if ($run->epic)
                    <flux:link :href="route('epics.show', $run->epic)" wire:navigate>{{ $run->epic->name }}</flux:link>
                @elseif ($run->issue)
                    <flux:link :href="route('issues.show', $run->issue->identifier())" wire:navigate>{{ $run->issue->identifier() }} {{ $run->issue->title }}</flux:link>
                @endif
            </flux:heading>
            <flux:badge>{{ $run->result->label() }}</flux:badge>
        </div>

        <dl class="grid grid-cols-[max-content_1fr] gap-x-6 gap-y-1 text-sm">
            <dt class="font-medium">{{ __('Author') }}</dt>
            <dd>{{ $run->author instanceof App\Contracts\Author ? $run->author->authorName() : __('Unknown') }}</dd>
            <dt class="font-medium">{{ __('Model') }}</dt>
            <dd>{{ $run->model }}</dd>
            <dt class="font-medium">{{ __('Effort') }}</dt>
            <dd>{{ $run->effort ?? __('Not recorded') }}</dd>
            <dt class="font-medium">{{ __('Started') }}</dt>
            <dd>{{ $run->started_at->toDayDateTimeString() }} UTC</dd>
            <dt class="font-medium">{{ __('Ended') }}</dt>
            <dd>{{ $run->ended_at ? $run->ended_at->toDayDateTimeString().' UTC' : __('Not yet') }}</dd>
            <dt class="font-medium">{{ __('Starting commit') }}</dt>
            <dd class="font-mono break-all">{{ $run->starting_commit ?? __('Not recorded') }}</dd>
            <dt class="font-medium">{{ __('Time cap') }}</dt>
            <dd>{{ $run->time_cap_hours ? trans_choice(':count hour|:count hours', $run->time_cap_hours) : __('None') }}</dd>
        </dl>
    </section>

    <section class="space-y-2">
        <flux:heading level="2">{{ __('Summary') }}</flux:heading>
        @if ($run->summary)
            <x-markdown :text="$run->summary" />
        @else
            <flux:text>{{ __('No summary yet.') }}</flux:text>
        @endif
    </section>

    <section class="space-y-6">
        <flux:heading level="2">{{ __('Issues worked') }}</flux:heading>

        @forelse ($run->entries as $entry)
            <article wire:key="entry-{{ $entry->issue->identifier() }}" class="space-y-3 border-s-2 border-zinc-200 ps-4 dark:border-zinc-700">
                <div class="flex flex-wrap items-center gap-2">
                    <flux:heading level="3">
                        <flux:link :href="route('issues.show', $entry->issue->identifier())" wire:navigate>{{ $entry->issue->identifier() }} {{ $entry->issue->title }}</flux:link>
                    </flux:heading>
                    <x-run-outcome :$entry />
                </div>
                <x-run-entry :$entry />
            </article>
        @empty
            <flux:text>{{ __('None yet.') }}</flux:text>
        @endforelse
    </section>

    <x-history :of="$run" />
</div>
