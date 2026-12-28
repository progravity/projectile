@props(['title', 'icon'])

@php($id = 'details-'.Str::slug($title))

{{-- A section of the right sidebar. Minimized, it is an icon that opens the sidebar. --}}
<section aria-labelledby="{{ $id }}">
    <button type="button" data-open-details="{{ $id }}" data-tip aria-label="{{ $title }}" class="hidden size-11 items-center justify-center rounded-lg text-ink2 hover:bg-track right-min:flex">
        <x-icon :name="$icon" :size="21" />
    </button>
    <div class="right-min:hidden">
        <h2 id="{{ $id }}" tabindex="-1" class="w-fit rounded-sm text-aside">{{ $title }}</h2>
        <div {{ $attributes->class('mt-2 break-words') }}>{{ $slot }}</div>
    </div>
</section>
