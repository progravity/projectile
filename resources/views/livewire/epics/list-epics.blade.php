<x-page>
    <x-list-header :$project :title="__('Epics')" :add="Gate::allows('contribute', $account) ? __('New epic') : null" to="new-epic" />

    @if ($epics->isEmpty())
        <p class="mt-8 text-muted">{{ __('No epics yet.') }}</p>
    @else
        <ul class="mt-6">
            @foreach ($epics as $epic)
                <x-row wire:key="epic-{{ $epic->public_id }}">
                    <a href="{{ route('epics.show', $epic) }}" wire:navigate class="link">{{ $epic->name }}</a>
                    <x-slot:supporting>
                        <p class="break-words">{{ $epic->summary }}</p>
                        <x-progress-bar :progress="$epic->progress()" class="mt-2 max-w-xs" />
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
        <form wire:submit="createEpic" id="new-epic" class="mt-13 scroll-mt-16 space-y-5 border-t border-line pt-10">
            <h2 class="text-section">{{ __('Add an epic') }}</h2>
            <flux:input wire:model="epicForm.name" :label="__('Name')" maxlength="100" required />
            <flux:input wire:model="epicForm.summary" :label="__('Summary')" :description="__('What it is for, in one line.')" maxlength="255" required />
            <flux:button type="submit" variant="primary">{{ __('Add epic') }}</flux:button>
        </form>
    @endcan
</x-page>
