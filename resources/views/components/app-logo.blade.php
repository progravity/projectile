<a href="{{ route('home') }}" {{ $attributes->class('inline-flex items-center gap-2.5 rounded-lg text-xl font-bold text-ink') }}>
    <x-icon name="logo" :size="24" class="text-accent" />{{ config('app.name') }}
</a>
