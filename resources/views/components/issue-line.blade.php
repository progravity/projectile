@props(['row', 'numbered' => false])

{{-- One issue of an epic in a list that a fold opens. --}}
<li {{ $attributes->class('flex items-baseline gap-3 py-[5px]') }}>
    @if ($numbered)
        <span class="w-[26px] shrink-0 text-sm text-muted tabular-nums">{{ $row->position }}</span>
    @endif
    <span class="min-w-0 flex-1 text-aside font-normal break-words text-ink2">{{ $row->issue->title }}@if ($row->position === null)<x-over :issue="$row->issue" />@endif</span>
    <x-identifier :issue="$row->issue" />
</li>
