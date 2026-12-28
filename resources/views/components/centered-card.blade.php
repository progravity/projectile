{{-- What a page outside the app's shell is made of: the logo, and one card
     below it in the middle of the page. --}}
<div class="flex min-h-dvh flex-col items-center px-3 py-8 sm:justify-center">
    <x-app-logo {{ $attributes->whereStartsWith('wire:navigate') }} />
    <main class="mt-6 w-full max-w-md rounded-card bg-card px-5 py-8 sm:px-10 sm:py-10">
        {{ $slot }}
    </main>
</div>
