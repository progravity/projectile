@props(['followUp'])

<div {{ $attributes->class('flex flex-wrap items-center gap-x-3 text-sm text-muted') }}>
    <x-byline :of="$followUp" :at="$followUp->created_at" />
    @if ($followUp->issue)
        <a href="{{ route('issues.show', $followUp->issue->identifier()) }}" wire:navigate class="link">{{ $followUp->issue->identifier() }}</a>
    @endif
    @if ($followUp->run)
        <a href="{{ route('runs.show', $followUp->run) }}" wire:navigate class="link">{{ __('Its run') }}</a>
    @endif
</div>
