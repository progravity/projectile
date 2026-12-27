@props(['epic'])

@php($health = $epic->health())

<div {{ $attributes->class('flex flex-wrap items-center gap-2') }}>
    <flux:badge size="sm">{{ $epic->status->label() }}</flux:badge>
    @if ($health)
        <flux:badge size="sm" :color="$health->color()">{{ $health->label() }}</flux:badge>
    @else
        <flux:text size="sm">{{ __('No runs yet') }}</flux:text>
    @endif
    <flux:text size="sm">{{ __(':finished of :count finished', ['finished' => $epic->finishedCount(), 'count' => $epic->runOrder->count()]) }}</flux:text>
</div>
