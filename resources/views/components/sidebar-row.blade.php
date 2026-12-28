@props(['icon' => null, 'label', 'as' => 'a', 'current' => false])

{{-- A row of the left sidebar. Minimized, only its icon is left, with a tooltip. --}}
<{{ $as }} @if ($as === 'button') type="button" @endif @if ($current) aria-current="page" @endif @if ($icon) data-tip-min="{{ $label }}" @endif {{ $attributes->class([
    'relative flex min-h-10 w-full items-center gap-2.5 rounded-lg px-2.5 text-start text-sm left-min:size-11 left-min:justify-center left-min:px-0',
    'bg-card font-semibold text-ink' => $current,
    'font-medium text-ink2 hover:bg-track' => ! $current,
]) }}>
    @if ($icon)
        <x-icon :name="$icon" />
    @endif
    <span class="min-w-0 truncate left-min:sr-only">{{ $label }}</span>
    {{ $slot }}
</{{ $as }}>
