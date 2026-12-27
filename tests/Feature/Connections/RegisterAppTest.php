<?php

use Laravel\Passport\Passport;

it('registers an app that is sent back to an allowed address', function (string $redirectUri) {
    $this->postJson('/oauth/register', ['client_name' => 'Claude', 'redirect_uris' => [$redirectUri]])
        ->assertCreated()->assertJsonPath('redirect_uris', [$redirectUri])->assertJsonMissingPath('client_secret');
})->with([
    'Claude chat' => 'https://claude.ai/api/mcp/auth_callback',
    'Claude chat, its other domain' => 'https://claude.com/api/mcp/auth_callback',
    'Claude Code' => 'http://localhost:51234/callback',
    'Claude Code, by number' => 'http://127.0.0.1:51234/callback',
]);

it('refuses an app that is sent back to any other address', function (string $redirectUri) {
    $this->postJson('/oauth/register', ['client_name' => 'Claude', 'redirect_uris' => ['https://claude.ai/api/mcp/auth_callback', $redirectUri]])
        ->assertBadRequest()->assertJsonPath('error', 'invalid_redirect_uri');

    expect(Passport::client()->count())->toBe(0);
})->with([
    'another site' => 'https://example.com/callback',
    'another path at Claude' => 'https://claude.ai/anything',
    'another path on this computer' => 'http://localhost:51234/anything',
    'a site that looks like this computer' => 'http://localhost:51234@example.com/callback',
    'a name that starts like this computer' => 'http://localhost.example.com:80/callback',
    'an app link' => 'cursor://callback',
]);

it('refuses Claude Code when local callbacks are not allowed', function () {
    config(['projectile.mcp.allow_local_callback' => false]);

    $this->postJson('/oauth/register', ['redirect_uris' => ['http://localhost:51234/callback']])->assertBadRequest();
});

it('tells an app where and how to connect', function () {
    $this->getJson('/.well-known/oauth-protected-resource/mcp')->assertOk()->assertExactJson([
        'resource' => url('/mcp'),
        'authorization_servers' => [url('/')],
        'scopes_supported' => ['mcp:use'],
        'bearer_methods_supported' => ['header'],
    ]);
    $this->getJson('/.well-known/oauth-authorization-server')->assertOk()->assertJson([
        'issuer' => url('/'),
        'authorization_endpoint' => url('/oauth/authorize'),
        'token_endpoint' => url('/oauth/token'),
        'registration_endpoint' => url('/oauth/register'),
        'code_challenge_methods_supported' => ['S256'],
        'token_endpoint_auth_methods_supported' => ['none'],
    ]);
});
