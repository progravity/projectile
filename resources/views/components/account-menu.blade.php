@php($user = auth()->user())

<div>
    <x-sidebar-row as="button" icon="account" :label="$user->name" popovertarget="account-menu" data-test="sidebar-menu-button" />

    <x-menu-panel id="account-menu" :label="__('Account')" class="w-[264px]">
        <div class="px-2.5 pb-2">
            <p class="truncate font-semibold">{{ $user->name }}</p>
            <p class="truncate text-xs text-muted">{{ $user->email }}</p>
        </div>
        <div class="mb-1.5 border-t border-line"></div>
        <a href="{{ route('profile.edit') }}" wire:navigate class="flex min-h-10 items-center gap-2.5 rounded-lg px-2.5 font-medium text-ink2 hover:bg-track">
            <x-icon name="account" />{{ __('Profile') }}
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" data-test="logout-button" class="flex min-h-10 w-full items-center gap-2.5 rounded-lg px-2.5 text-start font-medium text-ink2 hover:bg-track">
                <x-icon name="sign-out" />{{ __('Log out') }}
            </button>
        </form>
    </x-menu-panel>
</div>
