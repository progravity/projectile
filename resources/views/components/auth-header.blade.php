@props([
    'title',
    'description',
])

<div class="flex w-full flex-col text-center">
    <h1 class="text-[1.75rem] leading-tight font-bold break-words">{{ $title }}</h1>
    <p class="mt-2 text-balance text-muted">{{ $description }}</p>
</div>
