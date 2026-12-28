@props(['entry', 'issue' => null, 'byline' => null])

{{-- What a run did on one issue, as a row. The slot is its title. --}}
@php
    $facts = array_filter([
        match ($entry->checks_passed) { true => __('Checks passed'), false => __('Checks did not pass'), null => null },
        $entry->commit ? __('Commit :commit', ['commit' => $entry->commit]) : null,
    ]);
    $parts = array_filter([
        __('Deviations') => $entry->deviations,
        __('Noticed') => $entry->noticed,
        __('Deploy notes') => $entry->deploy_notes,
        __('Draft copy') => $entry->draft_copy,
    ]);
@endphp

<x-row :$issue {{ $attributes }}>
    {{ $slot }}
    <x-slot:supporting>
        <p><x-run-outcome :$entry />@foreach ($facts as $fact) &middot; <span class="wrap-anywhere">{{ $fact }}</span>@endforeach</p>
        {{ $byline }}
        @if ($entry->question)
            <p class="mt-1.5 break-words whitespace-pre-line text-ink"><span class="font-semibold">{{ __('Question') }}:</span> {{ $entry->question }}</p>
        @endif
        @if ($entry->note)
            <p class="mt-1.5 break-words whitespace-pre-line text-ink"><span class="font-semibold">{{ $entry->outcome?->noteLabel() ?? __('Note') }}:</span> {{ $entry->note }}</p>
        @endif
        @if ($parts !== [])
            <x-fold class="mt-1.5 text-ink">
                <x-slot:summary><span class="font-semibold">{{ Arr::join(array_keys($parts), ', ', __(' and ')) }}</span></x-slot:summary>
                <div class="mt-2 mb-3 space-y-5">
                    @foreach ($parts as $heading => $text)
                        <section>
                            <h3 class="mb-1 text-aside">{{ $heading }}</h3>
                            <x-markdown :$text />
                        </section>
                    @endforeach
                </div>
            </x-fold>
        @endif
    </x-slot:supporting>
</x-row>
