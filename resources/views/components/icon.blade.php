@props(['name', 'size' => 20])

{{-- The simple line icons of the shell. The rest of the app uses Flux's. --}}
<svg {{ $attributes->class('shrink-0') }} aria-hidden="true" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
    @switch($name)
        @case('logo') <path d="M3 16C5.5 8.5 10 5 16.5 4.5" /><circle cx="16.5" cy="4.5" r="1.4" fill="currentColor" /> @break
        @case('home') <path d="M3 9.5 10 3l7 6.5V17h-4.5v-4.5h-5V17H3z" /> @break
        @case('issues') <circle cx="10" cy="10" r="7" /><path d="m7 10 2.2 2.2L13.2 8" /> @break
        @case('epics') <path d="m10 3 7 3.8-7 3.8-7-3.8z" /><path d="m3 10.6 7 3.8 7-3.8" /> @break
        @case('runs') <path d="M6 4v12l10-6z" /> @break
        @case('follow-ups') <path d="M5 17V3.5h9l-1.8 3.2L14 10H5" /> @break
        @case('documents') <path d="M5.5 2.5h6l3.5 3.5v11.5h-9.5z" /><path d="M11.5 2.5V6H15" /> @break
        @case('projects') <path d="M2.5 5.5h5l1.8 2h8.2v8.5h-15z" /> @break
        @case('integrations') <path d="M7 3v4M13 3v4M5 7h10v3a5 5 0 0 1-10 0zM10 15v2.5" /> @break
        @case('settings') <path d="M3 6h9M15.5 6H17M3 14h1.5M8 14h9" /><circle cx="13.7" cy="6" r="1.8" /><circle cx="6.2" cy="14" r="1.8" /> @break
        @case('account') <circle cx="10" cy="6.8" r="3.3" /><path d="M3.8 17a6.2 6.2 0 0 1 12.4 0" /> @break
        @case('sign-out') <path d="M8 3.5H4v13h4M12 6.5l3.5 3.5-3.5 3.5M15.5 10H8" /> @break
        @case('about') <circle cx="10" cy="10" r="7" /><path d="M10 9.2v4.3M10 6.4v.1" /> @break
        @case('facts') <path d="M7.5 5H17M7.5 10H17M7.5 15H17M3.4 5h.1M3.4 10h.1M3.4 15h.1" /> @break
        @case('milestones') <path d="M10 2.5v15M10 4h6l-1.5 2L16 8h-6M10 10H4l-1.5 1.7L4 13.5h6" /> @break
        @case('times') <circle cx="10" cy="10" r="7" /><path d="M10 6v4l2.8 1.8" /> @break
        @case('commit') <circle cx="10" cy="10" r="3" /><path d="M2.5 10H7M13 10h4.5" /> @break
        @case('featured') <path d="m10 2.8 2.2 4.6 5 .7-3.6 3.5.9 5-4.5-2.4-4.5 2.4.9-5L2.8 8.1l5-.7z" /> @break
        @case('light') <circle cx="10" cy="10" r="3.2" /><path d="M10 2.8v1.6M10 15.6v1.6M2.8 10h1.6M15.6 10h1.6M4.9 4.9 6 6M14 14l1.1 1.1M15.1 4.9 14 6M6 14l-1.1 1.1" /> @break
        @case('dark') <path d="M16 11.8A6.6 6.6 0 0 1 8.2 4a6.6 6.6 0 1 0 7.8 7.8z" /> @break
        @case('system') <circle cx="10" cy="10" r="6.5" /><path d="M10 3.5a6.5 6.5 0 0 1 0 13z" fill="currentColor" /> @break
        @case('plus') <path d="M10 4v12M4 10h12" /> @break
        @case('check') <path d="m4.5 10.5 3.5 3.5 7.5-8" /> @break
        @case('search') <circle cx="9" cy="9" r="5.2" /><path d="m13 13 4 4" /> @break
        @case('menu') <path d="M3 5.5h14M3 10h14M3 14.5h14" /> @break
        @case('chevron-right') <path d="m8 5 5 5-5 5" /> @break
        @case('chevron-down') <path d="m5 8 5 5 5-5" /> @break
        @case('arrow-up') <path d="M10 16V4.5M5 9l5-5 5 5" /> @break
        @case('arrow-down') <path d="M10 4v11.5M5 11l5 5 5-5" /> @break
        @case('chevrons') <path d="m6.5 8 3.5-3.5L13.5 8M6.5 12l3.5 3.5 3.5-3.5" /> @break
    @endswitch
</svg>
