@props(['summary', 'supporting' => null])

{{-- One line that opens to show more below it. "supporting" is always shown. --}}
<div x-data="{ open: false }" {{ $attributes }}>
    <button type="button" aria-expanded="false" x-bind:aria-expanded="open" x-on:click="open = ! open" class="relative inline-flex min-h-[30px] items-center gap-2 text-start before:absolute before:-inset-x-2 before:-inset-y-[7px] hover:underline">
        {{ $summary }}
        <span class="text-accent">
            <x-icon name="chevron-right" :size="18" x-show="! open" />
            <x-icon name="chevron-down" :size="18" x-show="open" x-cloak />
        </span>
    </button>
    @if ($supporting)
        <div class="text-sm font-normal text-muted">{{ $supporting }}</div>
    @endif
    <div x-show="open" x-cloak>{{ $slot }}</div>
</div>
