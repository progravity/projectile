@props(['text'])

<div x-data="{ copied: false }" {{ $attributes->class('flex items-center justify-between gap-3 rounded-lg border border-line bg-code py-[3px] ps-4 pe-1') }}>
    <pre x-ref="text" tabindex="0" aria-label="{{ __('Command') }}" class="max-h-48 min-w-0 flex-1 overflow-auto py-2 font-mono text-sm wrap-anywhere whitespace-pre-wrap text-ink">{{ $text }}</pre>
    <button type="button" class="min-h-11 shrink-0 self-start rounded-lg px-4 text-sm font-semibold text-accent hover:bg-track" x-on:click="navigator.clipboard.writeText($refs.text.textContent); copied = true; setTimeout(() => copied = false, 2000)">
        <span x-show="! copied">{{ __('Copy') }}</span>
        <span x-show="copied" x-cloak role="status">{{ __('Copied') }}</span>
    </button>
</div>
