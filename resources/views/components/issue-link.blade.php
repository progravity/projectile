@props(['issue'])

<flux:link :href="route('issues.show', $issue->identifier())" wire:navigate {{ $attributes }}>{{ $issue->identifier() }} {{ $issue->title }}</flux:link>
