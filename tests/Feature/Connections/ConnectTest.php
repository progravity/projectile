<?php

use App\Actions\Integrations\SwitchIntegration;
use App\Enums\IntegrationRole;
use App\Mcp\Servers\ProjectileServer;
use App\Models\Account;
use App\Models\Integration;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Arr;
use JamesGifford\Auth\SystemRole;
use Laravel\Passport\Passport;

it('sends a guest to sign in before asking for consent', function () {
    $this->get(route('passport.authorizations.authorize', authorizationQuery(registerClaude())))
        ->assertRedirect(route('login'));
});

it('asks which integration a new connection is', function () {
    $user = owner();
    Integration::factory()->for($user->currentAccount)->create(['name' => 'My Claude']);
    Integration::factory()->for($user->currentAccount)->off()->create(['name' => 'Switched off']);
    Integration::factory()->create(['name' => 'Someone else\'s']);

    $this->actingAs($user)->get(route('passport.authorizations.authorize', authorizationQuery(registerClaude())))
        ->assertOk()
        ->assertSee(['Claude wants to connect to Projectile', $user->email, 'My Claude', 'A new integration', 'claude.ai'])
        ->assertDontSee(['Switched off', 'Someone else&#039;s'], escape: false);
});

it('connects as a new integration', function () {
    $user = owner();

    $tokens = connectClaude($user, ['integration' => 'new', 'name' => 'My Claude']);

    callMcp($tokens['access_token'], 'tools/call', ['name' => 'get_account'])->assertOk()->assertSee('My Claude');
    expect($user->currentAccount->integrations()->sole())->name->toBe('My Claude')->is_active->toBeTrue()
        ->and($tokens)->toMatchArray(['token_type' => 'Bearer', 'expires_in' => 3600]);
});

it('connects as an existing integration', function () {
    $user = owner();
    $integration = Integration::factory()->for($user->currentAccount)->create();

    connectClaude($user, ['integration' => $integration->public_id]);

    expect(Passport::token()->sole()->integration_id)->toBe($integration->id)
        ->and(Integration::count())->toBe(1);
});

it('asks again when an app that is already connected connects again', function () {
    $user = owner();
    $client = registerClaude();
    ['access_token' => $first] = connectClaude($user, ['integration' => 'new', 'name' => 'Chat'], $client);
    ['access_token' => $second] = connectClaude($user, ['integration' => 'new', 'name' => 'Code'], $client);

    callMcp($first, 'tools/call', ['name' => 'get_account'])->assertSee('Chat')->assertDontSee('Code');
    callMcp($second, 'tools/call', ['name' => 'get_account'])->assertSee('Code')->assertDontSee('Chat');
});

it('refuses a choice that is not a usable integration', function (Closure $choices, string $field) {
    $user = owner();
    Integration::factory()->for($user->currentAccount)->create(['name' => 'Taken']);

    approveClaude($user, registerClaude(), $choices($user->currentAccount))->assertSessionHasErrors($field);

    $this->assertDatabaseCount('oauth_auth_codes', 0);
    expect($user->currentAccount->integrations()->where('name', '!=', 'Off')->count())->toBe(1);
})->with([
    'none' => [fn () => [], 'integration'],
    'one that is off' => [fn (Account $account) => ['integration' => Integration::factory()->for($account)->off()->create(['name' => 'Off'])->public_id], 'integration'],
    'one of another account' => [fn () => ['integration' => Integration::factory()->create()->public_id], 'integration'],
    'a new one with no name' => [fn () => ['integration' => 'new', 'name' => ' '], 'name'],
    'a new one with a name that is taken' => [fn () => ['integration' => 'new', 'name' => 'Taken'], 'name'],
]);

it('lets only those who manage the account connect', function () {
    $account = owner()->currentAccount;
    $member = User::factory()->memberOf($account, SystemRole::MEMBER)->create();

    $this->actingAs($member)->get(route('passport.authorizations.authorize', authorizationQuery(registerClaude())))
        ->assertOk()->assertSee('Only the owner or an administrator')->assertDontSee('Approve');
    approveClaude($member, registerClaude(), ['integration' => 'new', 'name' => 'Mine'])->assertForbidden();

    expect(Integration::count())->toBe(0);
});

it('cannot connect to an account the user does not belong to', function () {
    $other = owner()->currentAccount;

    approveClaude(owner(), registerClaude(), ['account' => $other->public_id, 'integration' => 'new', 'name' => 'Mine'])
        ->assertForbidden();

    expect(Integration::count())->toBe(0);
});

it('gives no code through Passport\'s own approval, which knows no integration', function () {
    $query = authorizationQuery(registerClaude());
    $this->actingAs(owner())->get(route('passport.authorizations.authorize', $query));

    $response = $this->post(route('passport.authorizations.approve'), [
        'state' => $query['state'], 'client_id' => $query['client_id'], 'auth_token' => session('authToken'),
    ]);

    expect((string) $response->headers->get('Location'))->not->toContain('code=');
    $this->assertDatabaseCount('oauth_auth_codes', 0);
});

it('sends the app back without a code when denied', function () {
    $query = authorizationQuery(registerClaude());
    $this->actingAs(owner())->get(route('passport.authorizations.authorize', $query));

    $response = $this->delete(route('passport.authorizations.deny'), [
        'state' => $query['state'], 'client_id' => $query['client_id'], 'auth_token' => session('authToken'),
    ]);

    expect((string) $response->headers->get('Location'))
        ->toStartWith('https://claude.ai/api/mcp/auth_callback?')->toContain('error=access_denied');
});

it('requires an S256 code challenge', function (array $replace, array $without) {
    $query = [...Arr::except(authorizationQuery(registerClaude()), $without), ...$replace];

    $this->actingAs(owner())->get(route('passport.authorizations.authorize', $query))
        ->assertBadRequest()->assertJsonPath('error', 'invalid_request');
})->with([
    'the plain method' => [['code_challenge' => PKCE_VERIFIER, 'code_challenge_method' => 'plain'], []],
    'no method' => [[], ['code_challenge_method']],
    'no challenge' => [[], ['code_challenge', 'code_challenge_method']],
]);

it('stays the same integration when its access token is renewed', function () {
    $user = owner();
    $client = registerClaude();
    $tokens = connectClaude($user, ['integration' => 'new', 'name' => 'My Claude'], $client);
    connectClaude($user, ['integration' => 'new', 'name' => 'Other'], $client);

    $renewed = $this->post(route('passport.token'), [
        'grant_type' => 'refresh_token', 'client_id' => (string) $client->getKey(), 'refresh_token' => $tokens['refresh_token'],
    ])->assertOk();

    callMcp($renewed->json('access_token'), 'tools/call', ['name' => 'get_account'])->assertOk()->assertSee('My Claude');
    callMcp($tokens['access_token'])->assertUnauthorized();
});

it('turns away a request without a valid token, and says where to connect', function (?string $token) {
    callMcp($token)->assertUnauthorized()->assertHeader(
        'WWW-Authenticate', 'Bearer realm="mcp", resource_metadata="'.url('/.well-known/oauth-protected-resource/mcp').'"',
    );
})->with(['none' => null, 'one it did not issue' => 'not-a-token']);

it('stops a switched-off integration without touching the others, until it is on again', function () {
    $user = owner();
    ['access_token' => $off] = connectClaude($user, ['integration' => 'new', 'name' => 'Chat']);
    ['access_token' => $on] = connectClaude($user, ['integration' => 'new', 'name' => 'Code']);
    $chat = Integration::query()->where('name', 'Chat')->sole();

    app(SwitchIntegration::class)->handle($chat, false);
    callMcp($off, 'tools/call', ['name' => 'create_project', 'arguments' => ['name' => 'No', 'prefix' => 'NO']])
        ->assertForbidden()->assertSee('switched off');
    callMcp($on)->assertOk();
    expect(Project::count())->toBe(0);

    app(SwitchIntegration::class)->handle($chat, true);
    callMcp($off)->assertOk();
});

it('stops when whoever connected it no longer manages the account', function () {
    $account = owner()->currentAccount;
    $administrator = User::factory()->memberOf($account, SystemRole::ADMIN)->create();
    ['access_token' => $token] = connectClaude($administrator, ['integration' => 'new', 'name' => 'Theirs']);
    callMcp($token)->assertOk();

    $account->memberships()->where('user_id', $administrator->id)->delete();

    callMcp($token)->assertForbidden();
});

it('records when an integration was last used, at most every five minutes', function () {
    $this->freezeSecond();
    ['access_token' => $token] = connectClaude(owner(), ['integration' => 'new', 'name' => 'Chat']);
    $lastUsed = fn () => Integration::sole()->last_used_at?->toDateTimeString();
    expect($lastUsed())->toBeNull();

    callMcp($token);
    $first = now()->toDateTimeString();
    $this->travel(4)->minutes();
    callMcp($token);
    expect($lastUsed())->toBe($first);

    $this->travel(1)->minutes();
    callMcp($token);
    expect($lastUsed())->toBe(now()->toDateTimeString());
});

it('lists every tool on the first page', function () {
    ['access_token' => $token] = connectClaude(owner(), ['integration' => 'new', 'name' => 'Chat']);

    $response = callMcp($token)->assertOk()->assertJsonMissingPath('result.nextCursor');

    $tools = (new ReflectionClass(ProjectileServer::class))->getDefaultProperties()['tools'];
    expect($response->json('result.tools'))->toHaveCount(count($tools));
});

it('allows a connection 120 requests a minute', function () {
    ['access_token' => $token] = connectClaude(owner(), ['integration' => 'new', 'name' => 'Chat']);

    $limited = collect(range(1, 121))->map(fn () => callMcp($token)->status());

    expect($limited->countBy()->all())->toBe([200 => 120, 429 => 1]);
});

it('connects a new integration in the role that is chosen, or as a Builder', function (array $choices, IntegrationRole $role) {
    $user = owner();

    connectClaude($user, ['integration' => 'new', 'name' => 'Chat', ...$choices]);

    expect(Integration::sole()->role)->toBe($role);
})->with([
    'Planner' => [['role' => 'planner'], IntegrationRole::Planner],
    'Builder' => [['role' => 'builder'], IntegrationRole::Builder],
    'none chosen' => [[], IntegrationRole::Builder],
]);

it('keeps the role of an integration that is connected again', function () {
    $user = owner();
    $integration = Integration::factory()->for($user->currentAccount)->create();

    connectClaude($user, ['integration' => $integration->public_id, 'role' => 'builder']);

    expect($integration->fresh()->role)->toBe(IntegrationRole::Planner);
});
