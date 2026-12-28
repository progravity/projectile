@props(['label' => null, 'lead' => false, 'issue' => null, 'ruled' => true, 'supporting' => null, 'end' => null])

{{-- A row of a list. "label" is the 96px column at the left, null for a list
     that has none. "ruled" is whether a line separates it from the row above.
     "end" goes in the column at the right, where an issue's identifier is. --}}
<li @if (! $ruled) data-joined @endif {{ $attributes->class(['flex items-baseline gap-x-4 pb-3.5 has-[+_[data-joined]]:pb-1.5 max-sm:flex-wrap', 'border-t border-line pt-3.5' => $ruled, 'pt-1.5' => ! $ruled]) }}>
    @if ($label !== null)
        <span @class(['w-24 shrink-0 max-sm:w-full', 'max-sm:hidden' => $label === '', 'font-bold text-accent' => $lead, 'text-muted' => ! $lead])>{{ $label }}</span>
    @endif
    <div class="min-w-0 flex-1">
        <div @class(['break-words', 'font-semibold' => $lead, 'font-medium' => ! $lead])>{{ $slot }}</div>
        @if ($supporting?->hasActualContent())
            <div class="text-sm text-muted">{{ $supporting }}</div>
        @endif
    </div>
    @if ($issue)
        <a href="{{ route('issues.show', $issue->identifier()) }}" wire:navigate class="min-w-14 shrink-0 text-end text-sm font-medium whitespace-nowrap text-accent tabular-nums hover:text-ink hover:underline" aria-label="{{ $issue->identifier() }} {{ $issue->title }}">{{ $issue->identifier() }}</a>
    @elseif ($end)
        <div class="shrink-0 text-end text-sm">{{ $end }}</div>
    @endif
</li>
