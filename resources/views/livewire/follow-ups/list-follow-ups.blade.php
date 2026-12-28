<x-page>
    <x-list-header :$project :title="__('Follow-ups')" :add="Gate::allows('contribute', $account) ? __('New follow-up') : null" to="new-follow-up" />

    <div class="mt-6 max-w-48">
        <flux:select wire:model.live="state" :aria-label="__('Which follow-ups to show')">
            <flux:select.option value="open">{{ __('Open') }}</flux:select.option>
            <flux:select.option value="closed">{{ __('Closed') }}</flux:select.option>
            <flux:select.option value="">{{ __('Open and closed') }}</flux:select.option>
        </flux:select>
    </div>

    @if ($followUps->isEmpty())
        <p class="mt-8 text-muted">{{ __('No follow-ups to show.') }}</p>
    @else
        <ul class="mt-6">
            @foreach ($followUps as $followUp)
                <x-row wire:key="follow-up-{{ $followUp->public_id }}">
                    <span class="whitespace-pre-line">{{ $followUp->text }}</span>
                    <x-slot:supporting>
                        <x-follow-up-origin :$followUp />
                        @if ($followUp->becameIssue)
                            <p>{{ __('Closed. It became') }} <x-issue-link :issue="$followUp->becameIssue" /></p>
                        @elseif (! $followUp->isOpen())
                            <p>{{ __('Closed as handled') }}</p>
                        @endif
                    </x-slot:supporting>
                </x-row>
            @endforeach
        </ul>
        <x-page-links :paginator="$followUps" />
    @endif

    @can('contribute', $account)
        <form wire:submit="add" id="new-follow-up" class="mt-13 scroll-mt-16 space-y-5 border-t border-line pt-10">
            <h2 class="text-section">{{ __('Add a follow-up') }}</h2>
            <flux:textarea wire:model="followUpForm.text" :label="__('What to decide or do')" :description="__('It waits on the project’s home until someone handles it or turns it into an issue.')" rows="3" required />
            <flux:button type="submit" variant="primary">{{ __('Add follow-up') }}</flux:button>
        </form>
    @endcan
</x-page>
