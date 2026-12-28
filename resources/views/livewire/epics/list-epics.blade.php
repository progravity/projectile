<x-page>
    <x-trail :links="[$project->name => route('projects.show', $project->prefix)]" />
    <h1 class="text-title">{{ __('Epics') }}</h1>

    @if ($epics->isEmpty())
        <p class="mt-6 text-muted">{{ __('No epics yet.') }}</p>
    @else
        <ul class="mt-6">
            @foreach ($epics as $epic)
                <x-row wire:key="epic-{{ $epic->public_id }}">
                    <a href="{{ route('epics.show', $epic) }}" wire:navigate class="link">{{ $epic->name }}</a>
                    <x-slot:supporting>
                        {{ $epic->summary }}
                        <x-progress-bar :finished="$epic->finishedCount()" :total="$epic->runOrder->count()" class="mt-2 max-w-xs" />
                    </x-slot:supporting>
                    <x-slot:end>
                        <p>{{ $epic->status->label() }}</p>
                        @if ($epic->health())
                            <x-health :$epic />
                        @else
                            <p class="text-muted">{{ __('No runs yet') }}</p>
                        @endif
                    </x-slot:end>
                </x-row>
            @endforeach
        </ul>
    @endif

    @can('contribute', $account)
        <form wire:submit="createEpic" id="new-epic" class="mt-12 space-y-4">
            <h2 class="text-section">{{ __('Add an epic') }}</h2>
            <flux:input wire:model="epicForm.name" :label="__('Name')" maxlength="100" required />
            <flux:input wire:model="epicForm.summary" :label="__('Summary, in one line')" maxlength="255" required />
            <flux:button type="submit" variant="primary">{{ __('Add epic') }}</flux:button>
        </form>
    @endcan
</x-page>
