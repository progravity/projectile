@props(['of', 'at' => null, 'verb' => null])

{{-- Who made a record, such as "Written by Claude Code (Fable 5.2), 2 hours ago".
     "verb" is the words before the name. --}}
@php
    $author = $of->author;
    $name = $author instanceof App\Contracts\Author ? $author->authorName() : null;
    $model = $of instanceof App\Models\Run ? $of->model : $of->author_model;
    $who = $name && $model ? "{$name} ({$model})" : $name ?? $model ?? __('Unknown');
@endphp

<p {{ $attributes->class('text-sm text-muted') }}>{{ $verb ? "{$verb} {$who}" : $who }}@if ($at), <time datetime="{{ $at->toIso8601String() }}" title="{{ $at->toDayDateTimeString() }} UTC">{{ $at->diffForHumans() }}</time>@endif</p>
