@props(['links'])

{{-- The way back, as names and addresses. --}}
<nav aria-label="{{ __('Trail') }}" {{ $attributes->class('mb-3 flex flex-wrap items-center gap-x-2 text-sm') }}>
    @foreach ($links as $label => $address)
        <a href="{{ $address }}" wire:navigate class="link">{{ $label }}</a>
        @unless ($loop->last)
            <span aria-hidden="true" class="text-muted">/</span>
        @endunless
    @endforeach
</nav>
