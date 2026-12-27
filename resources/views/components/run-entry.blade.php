@props(['entry'])

<div {{ $attributes->class('space-y-3') }}>
    <dl class="grid grid-cols-[max-content_1fr] gap-x-4 gap-y-1 text-sm">
        <dt class="font-medium">{{ __('Commit') }}</dt>
        <dd class="font-mono break-all">{{ $entry->commit ?? __('None') }}</dd>
        <dt class="font-medium">{{ __('Checks') }}</dt>
        <dd>{{ match ($entry->checks_passed) { true => __('Passed'), false => __('Did not pass'), null => __('Not recorded') } }}</dd>
        @if ($entry->question)
            <dt class="font-medium">{{ __('Question') }}</dt>
            <dd class="whitespace-pre-line">{{ $entry->question }}</dd>
        @endif
        @if ($entry->note)
            <dt class="font-medium">{{ $entry->outcome?->noteLabel() ?? __('Note') }}</dt>
            <dd class="whitespace-pre-line">{{ $entry->note }}</dd>
        @endif
    </dl>

    @foreach ([
        __('Deviations') => $entry->deviations,
        __('Noticed') => $entry->noticed,
        __('Deploy notes') => $entry->deploy_notes,
        __('Draft copy') => $entry->draft_copy,
    ] as $heading => $text)
        @if ($text)
            <div class="space-y-1">
                <flux:heading level="4">{{ $heading }}</flux:heading>
                <x-markdown :$text />
            </div>
        @endif
    @endforeach
</div>
