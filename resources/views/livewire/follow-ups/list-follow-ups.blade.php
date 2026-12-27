<div class="max-w-4xl space-y-8">
    <flux:link :href="route('projects.show', $project->prefix)" wire:navigate>{{ $project->name }}</flux:link>
    <flux:heading size="xl" level="1">{{ __('Follow-ups') }}</flux:heading>

    <flux:select wire:model.live="state" :label="__('Show')" class="max-w-48">
        <flux:select.option value="open">{{ __('Open') }}</flux:select.option>
        <flux:select.option value="closed">{{ __('Closed') }}</flux:select.option>
        <flux:select.option value="">{{ __('All') }}</flux:select.option>
    </flux:select>

    @if ($followUps->isEmpty())
        <flux:text>{{ __('No follow-ups to show.') }}</flux:text>
    @else
        <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @foreach ($followUps as $followUp)
                <li wire:key="follow-up-{{ $followUp->public_id }}" class="space-y-1 py-3">
                    <p class="text-sm break-words whitespace-pre-line">{{ $followUp->text }}</p>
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
        <form wire:submit="add" class="max-w-2xl space-y-3">
            <flux:textarea wire:model="followUpForm.text" :label="__('Add a follow-up')" rows="3" required />
            <flux:button type="submit" size="sm">{{ __('Add follow-up') }}</flux:button>
        </form>
    @endcan
</div>
