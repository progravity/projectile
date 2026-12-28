<x-page>
    <x-trail :links="[
        $project->name => route('projects.show', $project->prefix),
        ...($epic ? [__('Runs') => route('projects.runs', $project->prefix)] : []),
    ]" />
    <h1 class="text-title break-words">{{ $epic ? __('Runs of :epic', ['epic' => $epic->name]) : __('Runs') }}</h1>
    @if ($epic)
        <p class="mt-1.5"><a href="{{ route('epics.show', $epic) }}" wire:navigate class="link text-sm">{{ __('Back to the epic') }}</a></p>
    @endif

    @if ($runs->isEmpty())
        <p class="mt-8 text-muted">{{ __('No runs yet.') }}</p>
    @else
        <ul class="mt-6">
            @foreach ($runs as $run)
                <x-row wire:key="run-{{ $run->public_id }}">
                    <a href="{{ route('runs.show', $run) }}" wire:navigate class="link">{{ __('Run on :subject', ['subject' => $run->epic->name ?? $run->issue?->identifier()]) }}</a>
                    <x-slot:supporting><x-byline :of="$run" :at="$run->started_at" :verb="__('Run by')" /></x-slot:supporting>
                    <x-slot:end>
                        <p @class(['font-semibold text-warn' => $run->result === App\Enums\RunResult::Stopped])>{{ $run->result->label() }}</p>
                        <p class="text-muted">{{ trans_choice(':count issue worked|:count issues worked', $run->entries_count) }}</p>
                    </x-slot:end>
                </x-row>
            @endforeach
        </ul>
        <x-page-links :paginator="$runs" />
    @endif
</x-page>
