{{-- Every error page. Laravel's own page for each code extends this one. --}}
@php
    $code = isset($exception) && method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 500;
    [$heading, $text] = match ($code) {
        401 => [__('Please sign in'), __('You need to be signed in to see this page.')],
        403 => [__('This page is not open to you'), __('Your account does not let you see it. If it should, ask the account’s owner.')],
        404 => [__('There is nothing here'), __('The address may be wrong, or what was here is gone.')],
        419 => [__('This page was open too long'), __('Nothing was saved. Go back, load the page again and try once more.')],
        429 => [__('Too many tries'), __('Wait a minute, then try again.')],
        default => $code < 500
            ? [__('That did not work'), __('Projectile could not do what was asked. Go back and try again.')]
            : [__('Something went wrong'), __('It is a problem in Projectile, not something you did. Try again in a moment.')],
    };
@endphp

<x-layouts::plain :title="$heading">
    <div class="text-center">
        <h1 class="text-[1.75rem] leading-tight font-bold">{{ $heading }}</h1>
        <p class="mt-2 text-balance text-ink2">{{ $text }}</p>
        <p class="mt-6"><a href="{{ url('/') }}" class="link inline-flex min-h-11 items-center">{{ __('Go to Projectile') }}</a></p>
        <p class="text-sm text-muted">{{ __('Error :code', ['code' => $code]) }}</p>
    </div>
</x-layouts::plain>
