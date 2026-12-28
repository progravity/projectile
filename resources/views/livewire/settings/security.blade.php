<x-settings.layout route="security.edit" :heading="__('Update password')" :subheading="__('Use a long, random one that you use nowhere else.')">
    <form method="POST" wire:submit="updatePassword" class="space-y-5">
        <flux:input wire:model="current_password" :label="__('Current password')" type="password" required autocomplete="current-password" viewable />
        <flux:input wire:model="password" :label="__('New password')" type="password" required autocomplete="new-password" passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}" viewable />
        <flux:input wire:model="password_confirmation" :label="__('Confirm password')" type="password" required autocomplete="new-password" passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}" viewable />
        <flux:button variant="primary" type="submit" data-test="update-password-button">{{ __('Save') }}</flux:button>
    </form>

    @if ($canManageTwoFactor)
        <section aria-labelledby="two-factor" class="mt-13" wire:cloak>
            <h2 id="two-factor" class="text-section">{{ __('Two-factor authentication') }}</h2>
            @if ($twoFactorEnabled)
                <p class="mt-1 text-muted">{{ __('It is on. Signing in asks for a code from the authenticator app on your phone.') }}</p>
                <livewire:settings.two-factor.recovery-codes :$requiresConfirmation />
                <flux:button variant="danger" wire:click="disable" class="mt-8">{{ __('Disable 2FA') }}</flux:button>
            @else
                <p class="mt-1 text-muted">{{ __('It is off. When it is on, signing in also asks for a code from an authenticator app on your phone.') }}</p>
                <flux:button wire:click="enable" class="mt-5">{{ __('Enable 2FA') }}</flux:button>
            @endif
        </section>
    @endif

    @if ($canManagePasskeys)
        <section aria-labelledby="passkeys" class="mt-13" wire:cloak>
            <h2 id="passkeys" class="text-section">{{ __('Passkeys') }}</h2>
            <p class="mt-1 text-muted">{{ __('Sign in without a password, with your fingerprint, face or device.') }}</p>
            @if ($passkeys === [])
                <p class="mt-5 text-muted">{{ __('No passkeys yet') }}</p>
            @else
                <ul class="mt-5">
                    @foreach ($passkeys as $passkey)
                        <x-row wire:key="passkey-{{ $passkey['id'] }}">
                            {{ $passkey['name'] }}
                            <x-slot:supporting>{{ collect([
                                $passkey['authenticator'],
                                __('Added :time', ['time' => $passkey['created_at_diff']]),
                                $passkey['last_used_at_diff'] ? __('Last used :time', ['time' => $passkey['last_used_at_diff']]) : null,
                            ])->filter()->join(' · ') }}</x-slot:supporting>
                            <x-slot:end><button type="button" wire:click="confirmDelete('{{ $passkey['id'] }}')" class="link min-h-11" aria-label="{{ __('Remove :passkey', ['passkey' => $passkey['name']]) }}">{{ __('Remove') }}</button></x-slot:end>
                        </x-row>
                    @endforeach
                </ul>
            @endif
            <div class="mt-5"><x-passkey-registration /></div>
        </section>
    @endif

    @if ($canManageTwoFactor)
        <flux:modal
            name="two-factor-setup-modal"
            class="max-w-md md:min-w-md"
            @close="closeModal"
            wire:model="showModal"
        >
            <div class="space-y-6">
                <div class="flex flex-col items-center space-y-4">
                    <div class="space-y-2 text-center">
                        <h2 class="text-section">{{ $this->modalConfig['title'] }}</h2>
                        <p class="text-muted">{{ $this->modalConfig['description'] }}</p>
                    </div>
                </div>

                @if ($showVerificationStep)
                    <div class="space-y-6">
                        <div
                            class="flex flex-col items-center space-y-3 justify-center"
                            x-data
                            x-init="$nextTick(() => $el.querySelector('input')?.focus())"
                        >
                            <flux:otp
                                name="code"
                                wire:model="code"
                                length="6"
                                label="OTP Code"
                                label:sr-only
                                class="mx-auto"
                            />
                        </div>

                        <div class="flex items-center space-x-3">
                            <flux:button
                                variant="outline"
                                class="flex-1"
                                wire:click="resetVerification"
                            >
                                {{ __('Back') }}
                            </flux:button>

                            <flux:button
                                variant="primary"
                                class="flex-1"
                                wire:click="confirmTwoFactor"
                                x-bind:disabled="$wire.code.length < 6"
                            >
                                {{ __('Confirm') }}
                            </flux:button>
                        </div>
                    </div>
                @else
                    @error('setupData')
                        <p role="alert" class="font-medium text-warn">{{ $message }}</p>
                    @enderror

                    <div class="flex justify-center">
                        <div class="relative w-64 overflow-hidden border rounded-lg border-line aspect-square">
                            @empty($qrCodeSvg)
                                <div class="absolute inset-0 flex items-center justify-center bg-card animate-pulse">
                                    <flux:icon.loading/>
                                </div>
                            @else
                            <div x-data class="flex items-center justify-center h-full p-4">
                                <div
                                    class="rounded-lg bg-card p-3 dark:bg-ink"
                                >
                                        {!! $qrCodeSvg !!}
                                    </div>
                                </div>
                            @endempty
                        </div>
                    </div>

                    <div>
                        <flux:button
                            :disabled="$errors->has('setupData')"
                            variant="primary"
                            class="w-full"
                            wire:click="showVerificationIfNecessary"
                        >
                            {{ $this->modalConfig['buttonText'] }}
                        </flux:button>
                    </div>

                    @if ($manualSetupKey !== '')
                        <div>
                            <p class="text-sm text-muted">{{ __('Or enter this code in the app:') }}</p>
                            <x-command-box :text="$manualSetupKey" :label="__('Setup code')" class="mt-2" />
                        </div>
                    @endif
                @endif
            </div>
        </flux:modal>
    @endif

    <flux:modal
        name="delete-passkey-modal"
        class="max-w-md md:min-w-md"
        @close="closeDeleteModal"
        wire:model="showDeleteModal"
    >
        <div class="space-y-6">
            <div class="space-y-2">
                <h2 class="text-section">{{ __('Remove passkey') }}</h2>
                <p class="text-muted">
                    {{ __('Are you sure you want to remove the passkey ":name"? You will no longer be able to use it to sign in.', ['name' => $deletingPasskeyName]) }}
                </p>
            </div>

            <div class="flex gap-3 justify-end">
                <flux:button
                    variant="outline"
                    wire:click="closeDeleteModal"
                >
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button
                    variant="danger"
                    wire:click="deletePasskey"
                >
                    {{ __('Remove passkey') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>
</x-settings.layout>
