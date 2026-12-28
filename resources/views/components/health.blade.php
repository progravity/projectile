@props(['epic'])

{{-- How an epic's latest run went, or its status before the first one. --}}
@php($health = $epic->health())

<span {{ $attributes->class(['font-semibold text-warn' => $health?->needsAttention(), 'text-muted' => ! $health?->needsAttention()]) }}>{{ $health?->label() ?? $epic->status->label() }}</span>
