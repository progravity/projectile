@props(['state' => 'upcoming', 'number', 'last' => false, 'name' => null, 'action' => null, 'pressed' => null])

{{-- "state" is finished, current, waiting or upcoming. With an "action", the
     circle is a button that does it, called "name". --}}
@php($circle = Arr::toCssClasses([
    'flex size-9 shrink-0 items-center justify-center rounded-full text-base font-bold tabular-nums',
    'bg-track text-ink' => $state === 'finished',
    'bg-accent text-btnfg' => $state === 'current',
    'border-2 border-warn text-ink' => $state === 'waiting',
    'border-2 border-field text-ink' => $state === 'upcoming',
]))

<li {{ $attributes->class('flex gap-5 max-sm:gap-3.5') }} @if ($state === 'current') aria-current="step" @endif>
    <div class="flex flex-col items-center">
        @if ($action)
            <button type="button" wire:click="{{ $action }}" aria-label="{{ $name }}" aria-pressed="{{ $pressed ? 'true' : 'false' }}" class="{{ $circle }} relative before:absolute before:-inset-1 hover:ring-2 hover:ring-field">
                @if ($state === 'finished') <x-icon name="check" /> @else {{ $number }} @endif
            </button>
        @else
            <span class="{{ $circle }}">
                @if ($state === 'finished') <x-icon name="check" /><span class="sr-only">{{ __('Finished') }}</span> @else {{ $number }} @endif
            </span>
        @endif
        @unless ($last)
            <div @class(['my-1.5 grow border-s-2 border-field', 'border-dashed' => $state !== 'finished'])></div>
        @endunless
    </div>
    <div @class(['min-w-0 flex-1', 'pb-7' => ! $last])>
        <div @class([
            'break-words',
            'text-[1.5rem] leading-[1.4] font-bold' => $state === 'current',
            'pt-[5px] text-muted' => $state === 'finished',
            'pt-[5px] font-semibold' => in_array($state, ['upcoming', 'waiting'], true),
        ])>{{ $title }}</div>
        {{ $slot }}
    </div>
</li>
