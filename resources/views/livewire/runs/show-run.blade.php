@php
    $project = $run->project;
    $author = $run->author instanceof App\Contracts\Author ? $run->author->authorName() : __('Unknown');
@endphp

<x-page>
    <x-trail :links="[$project->name => route('projects.show', $project->prefix), __('Runs') => route('projects.runs', $project->prefix)]" />

    <h1 class="text-title break-words">{{ $title }}</h1>
    <p class="mt-2 text-ink2">{{ App\Support\RunSentence::for($run) }}</p>

    <section aria-labelledby="issues" class="mt-10">
        <h2 id="issues" class="text-section">{{ __('Issues') }}</h2>
        @if ($run->entries->isEmpty())
            <p class="mt-4 text-muted">{{ __('It has not started on an issue.') }}</p>
        @else
            <ul class="mt-4">
                @foreach ($run->entries as $entry)
                    <x-run-entry wire:key="entry-{{ $entry->issue->identifier() }}" :$entry :issue="$entry->issue">{{ $entry->issue->title }}</x-run-entry>
                @endforeach
            </ul>
        @endif
    </section>

    <section aria-labelledby="summary" class="mt-12">
        <h2 id="summary" class="text-section">{{ __('Summary') }}</h2>
        @if ($run->summary)
            <x-markdown :text="$run->summary" class="mt-3" />
        @else
            <p class="mt-4 text-muted">{{ __('No summary yet.') }}</p>
        @endif
    </section>

    <x-history :of="$run" class="mt-12" />

    <x-slot:details>
        <x-details.section :title="__('Facts')" icon="facts">
            <dl class="facts">
                <dt>{{ __('Worked on') }}</dt>
                <dd>
                    @if ($run->epic)
                        <a href="{{ route('epics.show', $run->epic) }}" wire:navigate class="link">{{ $run->epic->name }}</a>
                    @elseif ($run->issue)
                        <x-issue-link :issue="$run->issue" />
                    @endif
                </dd>
                <dt>{{ __('Result') }}</dt>
                <dd>{{ $run->result->label() }}</dd>
                <dt>{{ $run->author instanceof App\Models\Integration ? __('Integration') : __('Run by') }}</dt>
                <dd>{{ $author }}</dd>
                <dt>{{ __('Model') }}</dt>
                <dd>{{ $run->model }}</dd>
                <dt>{{ __('Effort') }}</dt>
                <dd>{{ $run->effort ?? __('Not recorded') }}</dd>
            </dl>
        </x-details.section>

        <x-details.section :title="__('Times')" icon="times">
            <dl class="facts">
                <dt>{{ __('Started') }}</dt>
                <dd><x-date :at="$run->started_at" time /></dd>
                <dt>{{ __('Ended') }}</dt>
                <dd>@if ($run->ended_at)<x-date :at="$run->ended_at" time />@else{{ __('Not yet') }}@endif</dd>
                <dt>{{ __('Time cap') }}</dt>
                <dd>{{ $run->time_cap_hours ? trans_choice(':count hour|:count hours', $run->time_cap_hours) : __('None') }}</dd>
            </dl>
        </x-details.section>

        <x-details.section :title="__('Starting commit')" icon="commit">
            <p class="text-muted wrap-anywhere">{{ $run->starting_commit ?? __('Not recorded') }}</p>
        </x-details.section>
    </x-slot:details>
</x-page>
