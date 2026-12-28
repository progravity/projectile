@props(['paginator'])

{{-- The way to the pages of a list before and after this one. --}}
@if ($paginator->hasPages())
    <nav aria-label="{{ __('Pages') }}" class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-2 border-t border-line pt-4 text-sm">
        <p class="me-auto text-muted tabular-nums">{{ __(':first to :last of :count', ['first' => $paginator->firstItem(), 'last' => $paginator->lastItem(), 'count' => $paginator->total()]) }}</p>
        @foreach (['previousPage' => [! $paginator->onFirstPage(), __('Previous')], 'nextPage' => [$paginator->hasMorePages(), __('Next')]] as $go => [$isThere, $label])
            @if ($isThere)
                <button type="button" wire:key="{{ $go }}" wire:click="{{ $go }}" x-on:click="scrollTo(0, 0)" class="link min-h-11">{{ $label }}</button>
            @endif
        @endforeach
    </nav>
@endif
