@php
    /**
     * Passport's consent screen, where a new connection is given an integration.
     *
     * @var \Laravel\Passport\Client $client
     * @var \App\Models\User $user
     * @var array<int, \Laravel\Passport\Scope> $scopes
     * @var \Illuminate\Http\Request $request
     * @var string $authToken
     */
    $returnHost = parse_url((string) $request->query('redirect_uri'), PHP_URL_HOST);
    $account = $user->currentAccount;
    $mayConnect = $account !== null && $user->can('manage', $account);
    $integrations = $mayConnect ? $account->integrations()->where('is_active', true)->orderBy('name')->get() : collect();
    $new = App\Http\Controllers\ApproveConnectionController::NEW_INTEGRATION;
@endphp

<x-layouts::auth :title="__('Connect :client', ['client' => $client->name])">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__(':client wants to connect to Projectile', ['client' => $client->name])"
            :description="__('Signed in as :email', ['email' => $user->email])"
        />

        @if ($mayConnect)
            <form id="approve" method="POST" action="{{ route('connections.approve') }}" class="flex flex-col gap-4">
                @csrf
                <input type="hidden" name="state" value="{{ $request->state }}">
                <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
                <input type="hidden" name="auth_token" value="{{ $authToken }}">
                <input type="hidden" name="account" value="{{ $account->public_id }}">

                <p class="text-muted">{{ __('In :account, it will be able to:', ['account' => $account->name]) }}</p>
                <ul class="list-disc ps-5 text-sm">
                    @foreach ($scopes as $scope)
                        <li>{{ $scope->description }}</li>
                    @endforeach
                </ul>

                @if ($integrations->isEmpty())
                    <input type="hidden" name="integration" value="{{ $new }}">
                @else
                    <flux:select name="integration" :label="__('Connect as')">
                        @foreach ($integrations as $integration)
                            <flux:select.option :value="$integration->public_id" :selected="old('integration') === $integration->public_id">{{ $integration->name }}</flux:select.option>
                        @endforeach
                        <flux:select.option :value="$new" :selected="old('integration') === $new">{{ __('A new integration') }}</flux:select.option>
                    </flux:select>
                @endif

                <flux:input
                    name="name"
                    :value="old('name')"
                    maxlength="50"
                    :label="$integrations->isEmpty() ? __('Name this integration') : __('Name, for a new integration')"
                    :placeholder="__('My Claude')"
                    :required="$integrations->isEmpty()"
                />

                <flux:select name="role" :label="$integrations->isEmpty() ? __('Its role') : __('Role, for a new integration')">
                    @foreach ([App\Enums\IntegrationRole::Builder, App\Enums\IntegrationRole::Planner] as $role)
                        <flux:select.option :value="$role->value" :selected="old('role') === $role->value">{{ $role->label() }}: {{ $role->description() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </form>
        @else
            <p class="text-muted">{{ __('Only the owner or an administrator of the account can connect an AI to it.') }}</p>
        @endif

        @if ($returnHost)
            <p class="text-sm text-muted">{{ __('Either way, you’ll go back to :host.', ['host' => $returnHost]) }}</p>
        @endif

        <div class="flex gap-2">
            <form method="POST" action="{{ route('passport.authorizations.deny') }}" class="flex-1">
                @csrf
                @method('DELETE')
                <input type="hidden" name="state" value="{{ $request->state }}">
                <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
                <input type="hidden" name="auth_token" value="{{ $authToken }}">

                <flux:button type="submit" class="w-full">{{ __('Deny') }}</flux:button>
            </form>

            @if ($mayConnect)
                <flux:button type="submit" form="approve" variant="primary" class="flex-1">{{ __('Approve') }}</flux:button>
            @endif
        </div>
    </div>
</x-layouts::auth>
