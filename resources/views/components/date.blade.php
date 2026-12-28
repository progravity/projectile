@props(['at', 'time' => false])

{{-- A date, with the time of day when "time" is set. --}}
<time datetime="{{ $at->toIso8601String() }}" title="{{ $at->toDayDateTimeString() }} UTC" {{ $attributes }}>{{ $time ? $at->toDayDateTimeString().' UTC' : $at->format('M j, Y') }}</time>
