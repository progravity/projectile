@props(['state' => 'upcoming', 'number', 'last' => false, 'name' => null, 'action' => null, 'pressed' => null, 'issue' => null, 'label' => null, 'solid' => null, 'dense' => false])

{{-- "state" is finished, current, waiting, upcoming or canceled. With an
     "action", the circle is a button that does it, called "name". "label" is
     the word above a current step, such as "Next". "issue" puts its identifier
     at the right. "solid" is whether the line to the next step is solid, when
     that is not just whether this one is finished. "dense" is for a long path. --}}
@php($circle = Arr::toCssClasses([
    'flex size-9 shrink-0 items-center justify-center rounded-full tabular-nums',
    'text-base' => ! $dense,
    'text-sm' => $dense,
    'font-bold' => ! $dense || in_array($state, ['current', 'waiting'], true),
    'font-medium' => $dense && in_array($state, ['upcoming', 'canceled'], true),
    'bg-track text-ink' => $state === 'finished',
    'bg-accent text-btnfg' => $state === 'current',
    'border-2 border-warn' => $state === 'waiting',
    'text-warn' => $state === 'waiting' && $dense,
    'border-2 border-field' => in_array($state, ['upcoming', 'canceled'], true),
    'text-ink' => $state === 'upcoming' || ($state === 'waiting' && ! $dense),
    'text-muted' => $state === 'canceled',
]))

<li {{ $attributes->class(['flex', 'gap-5 max-sm:gap-3.5' => ! $dense, 'gap-[18px] max-sm:gap-3' => $dense]) }} @if ($state === 'current') aria-current="step" @endif>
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
            <div @class(['grow border-s-2 border-field', 'my-1.5' => ! $dense, 'my-[3px] min-h-1.5' => $dense, 'border-dashed' => ! ($solid ?? $state === 'finished')])></div>
        @endunless
    </div>
    <div @class(['min-w-0 flex-1', 'pb-7' => ! $last && ! $dense, 'pb-6' => ! $last && $dense && $state === 'current', 'pb-5' => ! $last && $dense && $state === 'waiting', 'pb-3.5' => ! $last && $dense && ! in_array($state, ['current', 'waiting'], true)])>
        @if ($label)
            <p class="text-sm leading-[1.3] font-bold text-accent">{{ $label }}</p>
        @endif
        {{-- What is below the title is as wide as the title, or the whole step on a small screen. --}}
        <div class="grid grid-cols-[minmax(0,1fr)_auto] items-baseline gap-x-4 max-sm:gap-x-3">
            <div @class([
                'col-span-full' => ! $issue,
                'break-words',
                'text-[1.5rem] leading-[1.4] font-bold' => $state === 'current' && ! $dense,
                'text-[1.375rem] leading-[1.4] font-bold' => $state === 'current' && $dense,
                'pt-[5px]' => $state !== 'current',
                'text-muted' => in_array($state, ['finished', 'canceled'], true),
                'font-semibold' => $state === 'waiting' || ($state === 'upcoming' && ! $dense),
                'font-medium' => $state === 'upcoming' && $dense,
            ])>{{ $title }}</div>
            <div @class(['min-w-0', 'col-span-full' => ! $issue, 'max-sm:col-span-full' => $issue])>{{ $slot }}</div>
            @if ($issue)
                <x-identifier :$issue class="col-start-2 row-start-1" />
            @endif
        </div>
    </div>
</li>
