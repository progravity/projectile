<div
    x-data="{
        color: document.documentElement.dataset.color,
        mode: document.documentElement.dataset.mode,
        choose(part, value) {
            this[part] = value;
            shell.setTheme(this.color, this.mode);
            $wire.save(this.color, this.mode);
        },
    }"
>
    <x-sidebar-row as="button" icon="light" :label="__('Appearance')" popovertarget="appearance">
        <span class="ms-auto font-normal text-muted left-min:sr-only">
            @foreach ($colors as $color)
                <span x-show="color === '{{ $color->value }}'" @if ($color !== $user->theme_color) x-cloak @endif>{{ $color->label() }}</span>
            @endforeach
        </span>
    </x-sidebar-row>

    <x-menu-panel id="appearance" :label="__('Appearance')" class="w-[264px]">
        <p id="appearance-mode" class="mb-2 text-xs font-semibold text-muted">{{ __('Mode') }}</p>
        <div role="group" aria-labelledby="appearance-mode" class="flex gap-2">
            @foreach ($modes as $mode)
                <button type="button" x-on:click="choose('mode', '{{ $mode->value }}')" x-bind:aria-pressed="mode === '{{ $mode->value }}'" class="flex min-h-[60px] flex-1 flex-col items-center justify-center gap-1 rounded-lg border-2 border-transparent bg-code text-xs font-semibold text-ink hover:bg-track aria-pressed:border-accent">
                    <x-icon :name="$mode->value" />{{ $mode->label() }}
                </button>
            @endforeach
        </div>

        <p id="appearance-color" class="mt-4 mb-1 text-xs font-semibold text-muted">{{ __('Color') }}</p>
        <div role="group" aria-labelledby="appearance-color">
            @foreach ($colors as $color)
                <button type="button" x-on:click="choose('color', '{{ $color->value }}')" x-bind:aria-pressed="color === '{{ $color->value }}'" class="group flex min-h-11 w-full items-center gap-3 rounded-lg px-2.5 text-start font-medium text-ink hover:bg-track">
                    <svg data-color="{{ $color->value }}" aria-hidden="true" width="26" height="26" viewBox="0 0 26 26" class="shrink-0">
                        <circle cx="13" cy="13" r="12" class="fill-(--ground)" />
                        <path d="M13 1a12 12 0 0 1 0 24z" class="fill-(--accent)" />
                        <circle cx="13" cy="13" r="12" fill="none" class="stroke-(--field)" />
                    </svg>
                    {{ $color->label() }}
                    @if ($color === App\Enums\ThemeColor::DEFAULT)
                        <span class="font-normal text-muted">{{ __('Default') }}</span>
                    @endif
                    <x-icon name="check" class="ms-auto hidden text-accent group-aria-pressed:block" />
                </button>
            @endforeach
        </div>
    </x-menu-panel>
</div>
