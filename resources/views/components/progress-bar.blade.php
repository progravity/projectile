@props(['finished', 'total'])

<div {{ $attributes }}>
    <div class="h-1.5 overflow-hidden rounded-full bg-track" aria-hidden="true">
        <div class="h-full rounded-full bg-accent" style="width: {{ $total > 0 ? round(100 * $finished / $total) : 0 }}%"></div>
    </div>
    <p class="mt-1.5 text-xs text-muted">{{ __(':finished of :count finished', ['finished' => $finished, 'count' => $total]) }}</p>
</div>
