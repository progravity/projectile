@php($project = $document->project)

<x-page>
    <x-trail :links="$project
        ? [$project->name => route('projects.show', $project->prefix), __('Documents') => route('projects.documents', $project->prefix)]
        : [__('All projects') => route('home'), __('Account documents') => route('home').'#account-documents']" />

    @if ($editing && $mayChange)
        <h1 class="text-title break-words">{{ __('Edit document') }}</h1>
        <form wire:submit="save" class="mt-6 space-y-5">
            <flux:input wire:model="documentForm.title" :label="__('Title')" required />
            <flux:textarea wire:model="documentForm.body" :label="__('Text')" :description="__('In Markdown.')" rows="24" />
            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
                <flux:button type="button" wire:click="cancelEdit">{{ __('Cancel') }}</flux:button>
            </div>
        </form>
    @else
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0 max-sm:w-full sm:flex-1">
                <h1 class="text-title break-words">{{ $document->title }}</h1>
                <x-byline :of="$document" :at="$document->created_at" :verb="__('Written by')" class="mt-2" />
            </div>
            @if ($mayChange)
                <flux:button wire:click="edit">{{ __('Edit document') }}</flux:button>
            @endif
        </header>

        @if ($document->body)
            <x-markdown :text="$document->body" class="mt-8" />
        @else
            <p class="mt-8 text-muted">{{ __('This document is empty.') }}</p>
        @endif
    @endif

    <x-history :of="$document" class="mt-12" />

    <x-slot:details>
        @if ($project)
            <x-details.section :title="__('Featured')" icon="featured">
                @if ($mayChange)
                    <flux:switch wire:click="feature({{ $document->is_featured ? 'false' : 'true' }})" :checked="$document->is_featured" :label="__('Show on the project home')" align="left" />
                @else
                    <p class="text-muted">{{ $document->is_featured ? __('It is shown on the project home.') : __('It is not shown on the project home.') }}</p>
                @endif
                <flux:error name="is_featured" />
            </x-details.section>
        @endif

        <x-details.section :title="__('About')" icon="about">
            <dl class="facts">
                <dt>{{ __('Created') }}</dt>
                <dd><x-date :at="$document->created_at" /></dd>
                <dt>{{ __('Last changed') }}</dt>
                <dd><x-date :at="$document->updated_at" /></dd>
            </dl>
        </x-details.section>
    </x-slot:details>
</x-page>
