@props(['progress', 'waiting' => 0, 'large' => false, 'note' => null])

{{-- "progress" is an App\Support\Progress. "waiting" is how many issues wait on
     the user. "large" is the one at the top of an epic. "note" follows the
     numbers. --}}
@php($width = fn (int $count): float => $progress->total > 0 ? round(100 * $count / $progress->total, 1) : 0)

@if ($large)
    <div {{ $attributes }}>
        <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
            <p>{!! __(':count finished', ['count' => '<strong class="text-[1.375rem]">'.e(__(':finished of :count', ['finished' => $progress->finished, 'count' => $progress->total])).'</strong>']) !!}</p>
            @if ($waiting > 0)
                <p class="font-semibold text-warn">{{ __(':count waiting on you', ['count' => $waiting]) }}</p>
            @endif
        </div>
        <div class="mt-2 flex h-2.5 gap-0.5 overflow-hidden rounded-full bg-track" aria-hidden="true">
            @if ($progress->finished > 0) <div class="bg-accent" style="width: {{ $width($progress->finished) }}%"></div> @endif
            @if ($waiting > 0) <div class="bg-warn" style="width: {{ $width($waiting) }}%"></div> @endif
        </div>
    </div>
@elseif ($progress->total === 0)
    <p {{ $attributes->class('text-xs text-muted') }}>{{ __('No issues yet') }}</p>
@else
    <div {{ $attributes }}>
        <div class="h-1.5 overflow-hidden rounded-full bg-track" aria-hidden="true">
            <div class="h-full rounded-full bg-accent" style="width: {{ $width($progress->finished) }}%"></div>
        </div>
        <p class="mt-1.5 text-xs text-muted">{{ __(':finished of :count finished', ['finished' => $progress->finished, 'count' => $progress->total]) }}@if ($note), {{ $note }}@endif</p>
    </div>
@endif
