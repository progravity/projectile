@props(['followUp'])

<div {{ $attributes->class('flex flex-wrap items-center gap-x-3 text-sm') }}>
    <x-author :of="$followUp" :at="$followUp->created_at" />
    @if ($followUp->issue)
        <flux:link :href="route('issues.show', $followUp->issue->identifier())" wire:navigate>{{ $followUp->issue->identifier() }}</flux:link>
    @endif
    @if ($followUp->run)
        <flux:link :href="route('runs.show', $followUp->run)" wire:navigate>{{ __('Its run') }}</flux:link>
    @endif
</div>
