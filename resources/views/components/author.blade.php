@props(['author' => null, 'at'])

<flux:text size="sm" {{ $attributes }}>
    {{ $author instanceof App\Contracts\Author ? $author->authorName() : __('Unknown') }}
    &middot;
    <time datetime="{{ $at->toIso8601String() }}" title="{{ $at->toDayDateTimeString() }} UTC">{{ $at->diffForHumans() }}</time>
</flux:text>
