@props(['entry'])

@php($isClosed = in_array($entry->outcome, [App\Enums\RunOutcome::Closed, null], true))

<span {{ $attributes->class(['font-semibold text-warn' => ! $isClosed]) }}>{{ $entry->outcome?->label() ?? __('No outcome yet') }}</span>
