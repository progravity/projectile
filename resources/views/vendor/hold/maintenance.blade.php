@php
    /*
     * The page shown while the app is down (`php artisan down`), through
     * resources/views/errors/503.blade.php. It is rendered before the session
     * starts, so it must not use the session, @csrf or old(). Do not switch to
     * `down --render`: that goes around the app, and the signup would stop
     * working. Every word it shows is here.
     */
    $copy = [
        'title'          => 'Temporarily down for maintenance',  // browser tab / <title>
        'heading'        => 'We\'ll be right back',
        'lede'           => 'We\'re making some improvements and will be back online shortly. Leave your email and we\'ll let you know the moment we\'re back.',

        // Maintenance-only extras below — each renders ONLY when non-empty
        // (and, like the mail template's header, adds no spacing when it
        // doesn't). 'apology' ships with default wording since it's almost
        // always wanted; 'eta' and 'contact' default to empty and are
        // entirely per-app. Keep 'eta' concrete — a real time/date beats a
        // vague "soon" — and 'contact' a channel that's actually staffed
        // right now, not a generic support address nobody's watching.
        'eta'            => '',  // plain-language return estimate, e.g. 'We expect to be back by 3pm PT'
        'apology'        => 'We know this is inconvenient — thank you for your patience.',
        'contact'        => '',  // optional; plain text or an <a href="mailto:...">link</a> — rendered UNESCAPED, see markup below

        'success'        => 'Thanks — we\'ll email you the moment we\'re back online.',
        'invalid'        => 'Please enter a valid email address.',
        'email_label'    => 'Email address',
        'email_placeholder' => 'you@example.com',
        'button'         => 'Notify me',
        'note'           => 'We\'ll email you once when we\'re back.',
        'honeypot_label' => 'Leave this field empty',  // off-screen; only bots see it
    ];
@endphp

<x-layouts::plain :title="$copy['title']">
    <div class="text-center">
        <h1 class="text-[1.75rem] leading-tight font-bold">{{ $copy['heading'] }}</h1>
        <p class="mt-2 text-ink2">{{ $copy['lede'] }}</p>
        @if ($copy['apology'] !== '') <p class="mt-3 text-ink2">{{ $copy['apology'] }}</p> @endif
        @if ($copy['eta'] !== '') <p class="mt-3 font-semibold">{{ $copy['eta'] }}</p> @endif
        <x-hold-form :$copy context="maintenance" />
        @if ($copy['contact'] !== '') <p class="mt-4 text-sm">{!! $copy['contact'] !!}</p> @endif
    </div>
</x-layouts::plain>
