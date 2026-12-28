<x-page>
    <x-trail :links="$document->project
        ? [$document->project->name => route('projects.show', $document->project->prefix), __('Documents') => route('projects.documents', $document->project->prefix)]
        : [__('Account documents') => route('home')]" />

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
        <div class="mb-8 flex flex-wrap items-start gap-3">
            <div class="min-w-0 sm:flex-1">
                <h1 class="text-title break-words">{{ $document->title }}</h1>
                <x-byline :of="$document" :at="$document->created_at" :verb="__('Written by')" class="mt-1.5" />
            </div>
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

    <x-history :of="$document" class="mt-12" />
</x-page>
