@php
    // Every word the page shows is here.
    $copy = [
        'title'          => 'Launching soon',       // browser tab / <title>
        'heading'        => 'We\'re launching soon',
        'lede'           => 'Leave your email and we\'ll let you know the moment we\'re live.',
        'success'        => 'You\'re on the list. We\'ll be in touch when we launch.',
        'invalid'        => 'Please enter a valid email address.',
        'email_label'    => 'Email address',
        'email_placeholder' => 'you@example.com',
        'button'         => 'Notify me',
        'note'           => 'We\'ll email you once when we\'re live.',
        'honeypot_label' => 'Leave this field empty',  // off-screen; only bots see it
    ];
@endphp

<x-layouts::plain :title="$copy['title']" :description="$copy['lede']">
    <div class="text-center">
        <h1 class="text-[1.75rem] leading-tight font-bold">{{ $copy['heading'] }}</h1>
        <p class="mt-2 text-ink2">{{ $copy['lede'] }}</p>
        <x-hold-form :$copy context="prelaunch" />
    </div>
</x-layouts::plain>
