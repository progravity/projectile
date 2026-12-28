@props(['issue'])

<a href="{{ route('issues.show', $issue->identifier()) }}" wire:navigate {{ $attributes->class('link') }}>{{ $issue->identifier() }} {{ $issue->title }}</a>
