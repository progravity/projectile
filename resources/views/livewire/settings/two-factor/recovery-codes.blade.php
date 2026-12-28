<div class="mt-6" wire:cloak x-data="{ showRecoveryCodes: false }">
    <h3 class="font-bold">{{ __('Recovery codes') }}</h3>
    <p class="mt-1 text-muted">{{ __('Each lets you sign in once if you lose your phone. Keep them in a password manager.') }}</p>

    <div class="mt-4 flex flex-wrap gap-3">
        <flux:button
            x-show="!showRecoveryCodes"
            wire:click="viewRecoveryCodes"
            @click="showRecoveryCodes = true;"
            aria-expanded="false"
            aria-controls="recovery-codes-section"
        >
            {{ __('View recovery codes') }}
        </flux:button>

        <flux:button
            x-show="showRecoveryCodes"
            @click="showRecoveryCodes = false"
            aria-expanded="true"
            aria-controls="recovery-codes-section"
        >
            {{ __('Hide recovery codes') }}
        </flux:button>

        @if (filled($recoveryCodes))
            <flux:button x-show="showRecoveryCodes" wire:click="regenerateRecoveryCodes">{{ __('Regenerate codes') }}</flux:button>
        @endif
    </div>

    <div x-show="showRecoveryCodes" x-cloak id="recovery-codes-section" class="mt-4">
        @error('recoveryCodes')
            <p role="alert" class="font-medium text-warn">{{ $message }}</p>
        @enderror

        @if (filled($recoveryCodes))
            <ul class="grid gap-1 rounded-lg border border-line bg-code p-4 font-mono text-sm" aria-label="{{ __('Recovery codes') }}">
                @foreach ($recoveryCodes as $code)
                    <li class="select-text" wire:loading.class="opacity-50">{{ $code }}</li>
                @endforeach
            </ul>
            <p class="mt-3 text-sm text-muted">{{ __('A code is removed once it is used. For more, choose Regenerate codes.') }}</p>
        @endif
    </div>
</div>
