@props(['text', 'label' => null])

{{-- Copies "text", and says so for two seconds. "label" is its accessible name
     when several are on one page. --}}
<button type="button" x-data="{ copied: false }" data-copy="{{ $text }}" @if ($label) aria-label="{{ $label }}" @endif x-on:click="navigator.clipboard.writeText($el.dataset.copy); copied = true; setTimeout(() => copied = false, 2000)" {{ $attributes->class('min-h-11 shrink-0 rounded-lg px-4 text-sm font-semibold text-accent hover:bg-track') }}>
    <span x-show="! copied">{{ __('Copy') }}</span>
    <span x-show="copied" x-cloak role="status">{{ __('Copied') }}</span>
</button>
