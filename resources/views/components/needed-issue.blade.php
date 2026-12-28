@props(['issue'])

{{-- An issue in the right sidebar, with its status. --}}
<div {{ $attributes->class('min-w-0 flex-1 break-words') }}>
    <a href="{{ route('issues.show', $issue->identifier()) }}" wire:navigate class="link">{{ $issue->identifier() }}</a>
    {{ $issue->title }} <span class="text-muted">&middot; {{ $issue->status->name }}</span>
</div>
