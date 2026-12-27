@props(['text'])

<div x-data="{ copied: false }" {{ $attributes->class('flex items-start gap-2') }}>
    <pre x-ref="text" class="max-h-48 min-w-0 flex-1 overflow-auto rounded-md bg-zinc-100 px-3 py-2 font-mono text-sm break-words whitespace-pre-wrap dark:bg-zinc-900">{{ $text }}</pre>
    <flux:button type="button" size="sm" x-on:click="navigator.clipboard.writeText($refs.text.textContent); copied = true; setTimeout(() => copied = false, 2000)">
        <span x-show="! copied">{{ __('Copy') }}</span>
        <span x-show="copied" x-cloak>{{ __('Copied') }}</span>
    </flux:button>
</div>
