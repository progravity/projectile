@props(['run', 'named' => true])

{{-- The latest run in the right sidebar. "named" is whether to say what it was on. --}}
@php($outcomes = $run->entries->countBy(fn (App\Models\RunEntry $entry): string => Str::lower($entry->outcome?->label() ?? __('No outcome yet'))))
@php($date = $run->started_at->format('M j'))

<p><a href="{{ route('runs.show', $run) }}" wire:navigate class="link">{{ $named ? $run->epic->name ?? $run->issue?->identifier() : $date }}</a>, @if ($named)<time datetime="{{ $run->started_at->toIso8601String() }}" title="{{ $run->started_at->toDayDateTimeString() }} UTC">{{ $date }}</time>@else{{ Str::lower($run->result->label()) }}@endif</p>
<p class="mt-0.5">@if ($named){{ $run->result->label() }}@if ($outcomes->isNotEmpty()): @endif @endif{{ $outcomes->map(fn (int $count, string $outcome) => "{$count} {$outcome}")->join(', ') }}</p>
<x-byline :of="$run" class="mt-0.5 text-xs!" />
