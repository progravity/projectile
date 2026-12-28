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
    <body class="flex min-h-dvh flex-col bg-ground text-base text-ink antialiased">
        <header class="flex justify-center pt-8 pb-5">
            <x-app-logo wire:navigate />
        </header>

        <main class="mx-3 mb-3 flex flex-1 flex-col items-center rounded-card bg-card px-5 py-10 sm:justify-center">
            <div class="flex w-full max-w-sm flex-col gap-6">
                {{ $slot }}
            </div>
        </main>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
