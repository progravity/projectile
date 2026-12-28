<x-page>
    <x-trail :links="[$run->project->name => route('projects.show', $run->project->prefix), __('Runs') => route('projects.runs', $run->project->prefix)]" />

    <section class="space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-title break-words">
                {{ __('Run on') }}
                @if ($run->epic)
                    <flux:link :href="route('epics.show', $run->epic)" wire:navigate>{{ $run->epic->name }}</flux:link>
                @elseif ($run->issue)
                    <flux:link :href="route('issues.show', $run->issue->identifier())" wire:navigate>{{ $run->issue->identifier() }} {{ $run->issue->title }}</flux:link>
                @endif
            </h1>
            <span @class(['font-semibold', 'text-warn' => $run->result === App\Enums\RunResult::Stopped, 'text-muted' => $run->result !== App\Enums\RunResult::Stopped])>{{ $run->result->label() }}</span>
        </div>

        <x-byline :of="$run" :at="$run->started_at" :verb="__('Run by')" />
    </section>

    <section class="mt-12 space-y-3">
        <h2 class="text-section">{{ __('Summary') }}</h2>
        @if ($run->summary)
            <x-markdown :text="$run->summary" />
        @else
            <flux:text>{{ __('No summary yet.') }}</flux:text>
        @endif
    </section>

    <section class="mt-12 space-y-6">
        <h2 class="text-section">{{ __('Issues worked') }}</h2>

        @forelse ($run->entries as $entry)
            <article wire:key="entry-{{ $entry->issue->identifier() }}" class="space-y-3 border-s-2 border-field ps-4">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-bold">
                        <flux:link :href="route('issues.show', $entry->issue->identifier())" wire:navigate>{{ $entry->issue->identifier() }} {{ $entry->issue->title }}</flux:link>
                    </h3>
                    <x-run-outcome :$entry />
                </div>
                <x-run-entry :$entry />
            </article>
        @empty
            <flux:text>{{ __('None yet.') }}</flux:text>
        @endforelse
    </section>

    <x-history :of="$run" class="mt-12" />

    <x-slot:details>
        <x-details.section :title="__('Facts')" icon="facts">
            <dl class="facts">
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
        </x-details.section>
    </x-slot:details>
</x-page>
