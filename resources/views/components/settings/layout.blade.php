@props(['route', 'heading', 'subheading'])

{{-- A page of the settings: the way to the others, then its own heading. --}}
<x-page>
    <h1 class="text-title">{{ __('Settings') }}</h1>

    <nav aria-label="{{ __('Settings') }}" class="mt-5 flex flex-wrap gap-x-6 border-b border-line text-sm">
        @foreach ([
            'profile.edit' => __('Profile'),
            'security.edit' => __('Security'),
            'statuses-and-labels.edit' => __('Statuses and labels'),
            'issue-template.edit' => __('Issue template'),
            'workflow-facts.edit' => __('Workflow facts'),
            'integrations.edit' => __('Integrations'),
        ] as $to => $label)
            <a href="{{ route($to) }}" wire:navigate @if ($to === $route) aria-current="page" @endif class="-mb-px flex min-h-11 items-center border-b-2 border-transparent font-medium text-ink2 hover:text-ink hover:underline aria-[current=page]:border-accent aria-[current=page]:font-semibold aria-[current=page]:text-accent">{{ $label }}</a>
        @endforeach
    </nav>

    <h2 class="mt-8 text-section">{{ $heading }}</h2>
    <p class="mt-1 text-muted">{{ $subheading }}</p>
    <div class="mt-6">{{ $slot }}</div>
</x-page>
