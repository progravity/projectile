<x-settings.layout route="profile.edit" :heading="__('Profile')" :subheading="__('Your name, and the email address you sign in with.')">
    <form wire:submit="updateProfileInformation" class="space-y-5">
        <flux:input wire:model="name" :label="__('Name')" type="text" required autocomplete="name" />
        <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

        @if ($this->hasUnverifiedEmail)
            <p class="text-sm text-muted">
                {{ __('Your email address is unverified.') }}
                <button type="button" wire:click="resendVerificationNotification" class="link min-h-11">{{ __('Send the verification email again') }}</button>
            </p>
        @endif

        <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
    </form>
</x-settings.layout>
