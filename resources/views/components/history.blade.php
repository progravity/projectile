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
                <x-byline :of="$change" :at="$change->created_at" />
                <p class="break-words">{{ Str::ucfirst($change->what) }}</p>
            </li>
        @empty
            <li><p class="text-muted">{{ __('No changes yet.') }}</p></li>
        @endforelse
    </ul>
    @if ($changes->count() > $limit)
        <p class="mt-3 text-sm text-muted">{{ __('Only the latest :count changes are shown.', ['count' => $limit]) }}</p>
    @endif
</details>
