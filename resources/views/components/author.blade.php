@props(['of', 'at'])

<flux:text size="sm" {{ $attributes }}>
    {{ $of->byline() ?? __('Unknown') }}
    &middot;
    <time datetime="{{ $at->toIso8601String() }}" title="{{ $at->toDayDateTimeString() }} UTC">{{ $at->diffForHumans() }}</time>
</flux:text>
