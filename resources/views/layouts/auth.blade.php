{{-- Signing in, and the pages between signing in and the app. --}}
@php
    $color = auth()->user()->theme_color ?? App\Enums\ThemeColor::DEFAULT;
    $mode = auth()->user()->theme_mode ?? App\Enums\ThemeMode::DEFAULT;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-color="{{ $color->value }}" data-mode="{{ $mode->value }}" @class(['dark' => $mode === App\Enums\ThemeMode::Dark])>
    <head>
        @include('partials.head')
    </head>
    <body class="bg-ground text-base text-ink antialiased">
        <x-centered-card wire:navigate>{{ $slot }}</x-centered-card>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
