@props(['row', 'milestones', 'isEditing'])

{{-- An issue of an epic while the run order is edited: what is known of it, and
     its form. The slot goes before the Edit button. --}}
@php($identifier = $row->issue->identifier())

<div class="flex flex-wrap items-start gap-x-3 gap-y-1">
    @if ($row->position !== null)
        <span wire:sort:handle class="flex h-11 cursor-grab items-center text-muted" title="{{ __('Drag to reorder') }}"><flux:icon.bars-3 class="size-5" /></span>
        <span class="w-7 shrink-0 pt-2.5 text-end text-sm text-muted tabular-nums">{{ $row->position }}</span>
    @endif
    <div class="min-w-0 flex-1 pt-2">
        <p class="font-medium break-words"><a href="{{ route('issues.show', $identifier) }}" wire:navigate class="link">{{ $identifier }}</a> {{ $row->issue->title }}</p>
        <div class="text-sm text-muted">
            <p>{{ collect([$row->issue->status->name, $row->milestone?->name, $row->needsLine()])->filter()->join(' · ') }}</p>
            @if ($row->delivers) <p>{{ __('Delivers: :what', ['what' => $row->delivers]) }}</p> @endif
            @if ($row->position === null) <p>{{ $row->left_out_reason }}</p> @endif
        </div>
    </div>
    <div class="flex shrink-0 max-sm:w-full max-sm:justify-end">
        {{ $slot }}
        <flux:button variant="ghost" size="sm" wire:click="editRow('{{ $identifier }}')" :aria-label="__('Edit :issue in this epic', ['issue' => $identifier])">{{ __('Edit') }}</flux:button>
    </div>
</div>
@if ($isEditing)
    <x-epic-row-form :$row :$milestones class="mt-3" wire:sort:ignore />
@endif
