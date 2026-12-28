@php
    $user = auth()->user();
    $section ??= match (true) {
        request()->routeIs('integrations.edit') => 'integrations',
        request()->routeIs('home') => 'projects',
        default => 'settings',
    };
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-color="{{ $user->theme_color->value }}" data-mode="{{ $user->theme_mode->value }}" @isset($project) data-project="{{ $project->prefix }}" @endisset @class(['dark' => $user->theme_mode === App\Enums\ThemeMode::Dark])>
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-dvh bg-ground text-ink antialiased md:flex">
        <header data-behind-drawer class="sticky top-0 z-20 flex items-center gap-2 bg-ground px-3 py-1.5 md:hidden">
            <button type="button" data-open-drawer aria-label="{{ __('Open menu') }}" aria-expanded="false" aria-controls="sidebar" class="flex size-11 items-center justify-center rounded-lg hover:bg-track">
                <x-icon name="menu" :size="22" />
            </button>
            <x-app-logo wire:navigate />
        </header>

        <div data-close-drawer class="fixed inset-0 z-30 hidden bg-ground/80 max-md:in-data-drawer:block"></div>

        <nav id="sidebar" data-side="left" aria-label="{{ __('Sidebar') }}" class="flex shrink-0 flex-col bg-ground max-md:invisible max-md:fixed max-md:inset-y-0 max-md:start-0 max-md:z-40 max-md:w-[280px] max-md:max-w-[calc(100vw-2rem)] max-md:border-e max-md:border-line max-md:in-data-drawer:visible md:sticky md:top-0 md:h-dvh md:w-[280px] left-min:w-[68px]">
            <div class="flex items-center px-3 pt-4 pb-1">
                <x-app-logo wire:navigate class="ms-2.5 left-min:hidden" />
                <x-sidebar-toggle side="left" controls="sidebar" :open="__('Open sidebar')" :minimize="__('Minimize sidebar')" :close="__('Close menu')" class="ms-auto" />
            </div>

            <div data-scroll class="flex min-h-0 flex-1 flex-col overflow-y-auto overscroll-contain px-3 pt-1.5 [scrollbar-width:thin] left-min:pt-1 left-min:[scrollbar-width:none]">
                <livewire:shell.sidebar :project="$project ?? null" :$section :epic="$epic ?? null" />

                <div class="min-h-6 grow"></div>

                <div class="sticky bottom-0 flex flex-col gap-px bg-ground pt-2 pb-3">
                    <livewire:shell.appearance-menu />
                    <x-sidebar-row icon="integrations" :label="__('Integrations')" :href="route('integrations.edit')" :current="$section === 'integrations'" wire:navigate />
                    <x-sidebar-row icon="settings" :label="__('Settings')" :href="route('profile.edit')" :current="$section === 'settings'" wire:navigate />
                    <x-account-menu />
                </div>
            </div>
        </nav>

        <div data-behind-drawer class="min-w-0 flex-1">
            {{ $slot }}
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
