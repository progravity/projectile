@php
    $copy = [
        'title'   => 'Email confirmed',
        'heading' => 'You\'re confirmed!',
        'body'    => 'Thanks — your email address is confirmed. We\'ll be in touch.',
        'link'    => 'Back to the site',
    ];
@endphp

<x-layouts::plain :title="$copy['title']">
    <div class="text-center">
        <h1 class="text-[1.75rem] leading-tight font-bold">{{ $copy['heading'] }}</h1>
        <p class="mt-2 text-ink2">{{ $copy['body'] }}</p>
        <p class="mt-6"><a href="{{ url('/') }}" class="link inline-flex min-h-11 items-center">{{ $copy['link'] }}</a></p>
    </div>
</x-layouts::plain>
