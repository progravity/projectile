{{-- A page with no session and no scripts of its own, such as an error page.
     It has the colors of the user if one is already known, and never looks for
     one, since the database may be what failed. --}}
@php
    $user = auth()->hasUser() ? auth()->user() : null;
    $color = $user->theme_color ?? App\Enums\ThemeColor::DEFAULT;
    $mode = $user->theme_mode ?? App\Enums\ThemeMode::DEFAULT;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-color="{{ $color->value }}" data-mode="{{ $mode->value }}" @class(['dark' => $mode === App\Enums\ThemeMode::Dark])>
    <head>
        @include('partials.head')
        @isset($description)
            <meta name="description" content="{{ $description }}">
            <meta property="og:title" content="{{ $title }}">
            <meta property="og:description" content="{{ $description }}">
            <meta property="og:type" content="website">
            <meta property="og:url" content="{{ url()->current() }}">
            <meta name="twitter:card" content="summary">
        @else
            <meta name="robots" content="noindex, nofollow">
        @endisset
    </head>
    <body class="bg-ground text-base text-ink antialiased">
        <x-centered-card>{{ $slot }}</x-centered-card>
    </body>
</html>
