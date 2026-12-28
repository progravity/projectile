@props(['issue'])

{{-- An issue's identifier in its own column at the right of a row, linked to it. --}}
<a href="{{ route('issues.show', $issue->identifier()) }}" wire:navigate {{ $attributes->class('min-w-14 shrink-0 text-end text-sm font-medium whitespace-nowrap text-accent tabular-nums hover:text-ink hover:underline') }} aria-label="{{ $issue->identifier() }} {{ $issue->title }}">{{ $issue->identifier() }}</a>
