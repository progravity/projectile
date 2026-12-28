@props(['issue', 'answer' => null])

{{-- What an issue in review asks of the user: its question, or a look at the
     work. "answer" is the address of the place to answer it. --}}
@php($question = $issue->question())

<div {{ $attributes->class('rounded-lg border border-line bg-code px-[18px] py-3.5') }}>
    <p class="text-sm font-bold text-warn">{{ $question ? __('Waiting on your answer') : __('Waiting on you') }}</p>
    <p class="mt-0.5 break-words whitespace-pre-line">{{ $question ?? __('Check the work') }}</p>
    @if ($question && $answer)
        <a href="{{ $answer }}" @if (! str_starts_with($answer, '#')) wire:navigate @endif class="link -mb-2 flex min-h-11 w-fit items-center" aria-label="{{ __('Answer :issue', ['issue' => $issue->identifier()]) }}">{{ __('Answer') }}</a>
    @endif
</div>
