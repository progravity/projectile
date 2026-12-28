@props(['id', 'label', 'from' => 'above'])

{{-- A menu opened by a button with this popovertarget. The browser puts it above
     the page, closes it on Escape or a click outside, and returns the focus. --}}
<div popover id="{{ $id }}" role="dialog" aria-label="{{ $label }}" {{ $attributes->class([
    'fixed inset-auto m-0 rounded-menu border border-field bg-card p-3 text-sm text-ink shadow-menu [position-try-fallbacks:flip-block,flip-inline] max-h-[calc(100dvh-1rem)] overflow-y-auto',
    '[position-area:block-start_span-inline-end] my-2 left-min:my-0 left-min:mx-3 left-min:[position-area:inline-end_span-block-start]' => $from === 'above',
    '[position-area:inline-end_span-block-end] mx-3' => $from === 'beside',
]) }}>{{ $slot }}</div>
