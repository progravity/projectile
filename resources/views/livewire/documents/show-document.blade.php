<div class="max-w-3xl space-y-6">
    @if ($document->project)
        <flux:link :href="route('projects.show', $document->project->prefix)" wire:navigate>{{ $document->project->name }}</flux:link>
    @else
        <flux:link :href="route('home')" wire:navigate>{{ __('Account documents') }}</flux:link>
    @endif

    @if ($editing)
        <form wire:submit="save" class="space-y-4">
            <flux:input wire:model="documentForm.title" :label="__('Title')" required />
            <flux:textarea wire:model="documentForm.body" :label="__('Body')" rows="24" />
            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
                <flux:button type="button" wire:click="cancelEdit">{{ __('Close') }}</flux:button>
            </div>
        </form>
    @else
        <div class="flex items-start gap-3">
            <div>
                <flux:heading size="xl" level="1">{{ $document->title }}</flux:heading>
                <x-author :of="$document" :at="$document->created_at" />
            </div>
            <flux:spacer />
            @can('contribute', $account)
                @if ($document->is_featured)
                    <flux:button size="sm" wire:click="feature(false)">{{ __('Stop featuring') }}</flux:button>
                @elseif ($document->project)
                    <flux:button size="sm" wire:click="feature(true)">{{ __('Feature') }}</flux:button>
                @endif
                <flux:button size="sm" wire:click="edit">{{ __('Edit document') }}</flux:button>
            @endcan
        </div>

        @if ($document->body)
            <x-markdown :text="$document->body" />
        @else
            <flux:text>{{ __('This document is empty.') }}</flux:text>
        @endif
    @endif

    <x-history :of="$document" />
</div>
