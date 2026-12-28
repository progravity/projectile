@props(['details' => null])

{{-- What every page of the app is made of: the main card, and the right sidebar
     when the page has details. --}}
<div {{ $attributes->class('flex min-w-0 max-lg:flex-col lg:min-h-dvh') }}>
    <main @class([
        'min-w-0 rounded-card bg-card px-5 py-7 text-base sm:px-8 md:my-3 md:me-3 lg:flex-1 lg:px-13 lg:pt-10 lg:pb-12 max-md:mx-3 max-md:mb-3',
        'lg:me-0' => $details,
    ])>
        <div class="mx-auto max-w-[800px]">{{ $slot }}</div>
    </main>

    @if ($details)
        <aside id="details" data-side="right" aria-label="{{ __('Details') }}" class="shrink-0 text-sm max-lg:px-3 max-lg:pb-6 max-md:px-5 lg:sticky lg:top-0 lg:flex lg:h-dvh lg:w-[292px] lg:flex-col right-min:w-[68px]">
            <div class="flex items-center lg:px-3 lg:pt-4 lg:pb-1">
                <x-sidebar-toggle side="right" controls="details" :open="__('Open details')" :minimize="__('Minimize details')" class="max-lg:hidden" />
                <span class="ms-1.5 font-semibold text-muted max-lg:ms-3 max-lg:mt-3 max-md:ms-0 right-min:hidden">{{ __('Details') }}</span>
            </div>
            <div data-scroll class="flex flex-col gap-8 pt-3.5 ps-3.5 pe-3 max-md:px-0 lg:min-h-0 lg:flex-1 lg:overflow-y-auto lg:ps-[26px] lg:pe-6 lg:pb-6 lg:[scrollbar-width:thin] right-min:gap-px right-min:px-3 right-min:pt-1 right-min:[scrollbar-width:none]">
                {{ $details }}
            </div>
        </aside>
    @endif
</div>
