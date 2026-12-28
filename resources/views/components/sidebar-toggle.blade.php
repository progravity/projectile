@props(['side', 'controls', 'open', 'minimize', 'close' => null])

@php($left = $side === 'left')

{{-- resources/js/app.js keeps the name and state right, so Livewire leaves it alone. --}}
<button type="button" wire:ignore data-toggle="{{ $side }}" data-tip data-label-open="{{ $open }}" data-label-minimize="{{ $minimize }}" data-label-close="{{ $close }}" aria-label="{{ $minimize }}" aria-expanded="true" aria-controls="{{ $controls }}" {{ $attributes->class('flex size-11 shrink-0 items-center justify-center rounded-lg text-ink hover:bg-track') }}>
    <svg aria-hidden="true" width="22" height="22" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round">
        <rect x="{{ $left ? 2.75 : 12.5 }}" y="4" width="4.75" height="12" fill="currentColor" stroke="none" opacity="0.45" class="{{ $left ? 'left-min:hidden' : 'right-min:hidden' }}" />
        <rect x="2" y="3.5" width="16" height="13" rx="3" />
        <path d="M{{ $left ? 7.5 : 12.5 }} 3.5v13" />
    </svg>
</button>
