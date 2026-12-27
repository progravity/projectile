@props(['row', 'milestones'])

<div {{ $attributes->class('max-w-2xl space-y-4 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700') }}>
    <flux:error name="rowForm.issue" />

    <form wire:submit="saveRow" class="space-y-3">
        <flux:input wire:model="rowForm.delivers" :label="__('What it delivers, in one line')" maxlength="255" />
        @if ($milestones->isNotEmpty())
            <flux:select wire:model="rowForm.milestone" :label="__('Milestone')">
                <flux:select.option value="">{{ __('None') }}</flux:select.option>
                @foreach ($milestones as $item)
                    <flux:select.option :value="$item->public_id">{{ $item->name }}</flux:select.option>
                @endforeach
            </flux:select>
        @endif
        <div class="flex gap-2">
            <flux:button type="submit" size="sm" variant="primary">{{ __('Save') }}</flux:button>
            <flux:button type="button" size="sm" wire:click="closeRow">{{ __('Close') }}</flux:button>
        </div>
    </form>

    <form wire:submit="leaveOut" class="space-y-3">
        <flux:input wire:model="rowForm.reason" :label="__('Reason to leave it out of the run')" maxlength="255" required />
        <flux:button type="submit" size="sm">{{ $row->position === null ? __('Save reason') : __('Leave out of the run') }}</flux:button>
    </form>

    <div class="flex gap-2">
        @if ($row->position === null)
            <flux:button type="button" size="sm" wire:click="putInRunOrder">{{ __('Put in the run order') }}</flux:button>
        @endif
        <flux:button type="button" size="sm" variant="danger" wire:click="removeIssue" wire:confirm="{{ __('Remove this issue from the epic? The issue itself stays.') }}">{{ __('Remove from the epic') }}</flux:button>
    </div>
</div>
