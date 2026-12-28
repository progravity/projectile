<x-layouts::auth :title="__('Email verification')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Verify your email address')" :description="__('Please verify your email address by clicking on the link we just emailed to you.')" />

        @if (session('status') == 'verification-link-sent')
            <x-auth-session-status class="text-center" :status="__('A new verification link has been sent to the email address you provided during registration.')" />
        @endif

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <flux:button type="submit" variant="primary" class="w-full">{{ __('Resend verification email') }}</flux:button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="text-center">
            @csrf
            <button type="submit" class="link min-h-11 text-sm" data-test="logout-button">{{ __('Log out') }}</button>
        </form>
    </div>
</x-layouts::auth>
