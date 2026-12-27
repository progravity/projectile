@props(['of'])

@php
    $limit = 50;
    $changes = $of->history()->with('author')->limit($limit + 1)->get();
@endphp

<details {{ $attributes->class('space-y-3') }}>
    <summary class="cursor-pointer text-sm font-medium">{{ __('History') }}</summary>
    <ul class="mt-3 space-y-3">
        @forelse ($changes->take($limit) as $change)
            <li wire:key="change-{{ $loop->remaining }}-{{ $changes->count() }}">
                <x-author :author="$change->author" :at="$change->created_at" />
                <flux:text class="break-words">{{ Str::ucfirst($change->what) }}</flux:text>
            </li>
        @empty
            <li><flux:text>{{ __('No changes yet.') }}</flux:text></li>
        @endforelse
    </ul>
    @if ($changes->count() > $limit)
        <flux:text size="sm">{{ __('Only the latest :count changes are shown.', ['count' => $limit]) }}</flux:text>
    @endif
</details>
