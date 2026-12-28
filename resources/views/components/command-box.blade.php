@props(['text', 'label' => null])

<div {{ $attributes->class('flex items-center justify-between gap-3 rounded-lg border border-line bg-code py-[3px] ps-4 pe-1') }}>
    <pre tabindex="0" aria-label="{{ $label ?? __('Command') }}" class="max-h-48 min-w-0 flex-1 overflow-auto py-2 font-mono text-sm wrap-anywhere whitespace-pre-wrap text-ink">{{ $text }}</pre>
    <x-copy-button :$text class="self-start" />
</div>
