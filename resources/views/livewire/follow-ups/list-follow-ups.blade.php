<x-page>
    <x-trail :links="[$project->name => route('projects.show', $project->prefix)]" />
    <h1 class="text-title mb-6">{{ __('Follow-ups') }}</h1>

    <flux:select wire:model.live="state" :label="__('Show')" class="mb-6 max-w-48">
        <flux:select.option value="open">{{ __('Open') }}</flux:select.option>
        <flux:select.option value="closed">{{ __('Closed') }}</flux:select.option>
        <flux:select.option value="">{{ __('All') }}</flux:select.option>
    </flux:select>

    @if ($followUps->isEmpty())
        <flux:text>{{ __('No follow-ups to show.') }}</flux:text>
    @else
        <ul class="divide-y divide-line border-t border-line">
            @foreach ($followUps as $followUp)
                <li wire:key="follow-up-{{ $followUp->public_id }}" class="space-y-1 py-3">
                    <p class="font-medium break-words whitespace-pre-line">{{ $followUp->text }}</p>
                    <x-follow-up-origin :$followUp />
                    @if ($followUp->becameIssue)
                        <flux:text size="sm">{{ __('Closed. It became') }} <x-issue-link :issue="$followUp->becameIssue" /></flux:text>
                    @elseif (! $followUp->isOpen())
                        <flux:text size="sm">{{ __('Closed as handled') }}</flux:text>
                    @endif
                </li>
            @endforeach
        </ul>
        {{ $followUps->links() }}
    @endif

    @can('contribute', $account)
        <form wire:submit="add" class="mt-12 space-y-3">
            <flux:textarea wire:model="followUpForm.text" :label="__('Add a follow-up')" rows="3" required />
            <flux:button type="submit" size="sm">{{ __('Add follow-up') }}</flux:button>
        </form>
    @endcan
</x-page>
